<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Backup data (SRS FR-21).
 *
 * Hanya Super Admin yang dapat meminta dan mengunduh backup database dalam
 * format SQL. Dump dibuat langsung dari koneksi database aktif (PDO) agar
 * tidak bergantung pada binary `mysqldump` yang belum tentu tersedia, serta
 * agar password database tidak pernah muncul pada command line.
 *
 * Berkas dump memuat hash password sehingga diperlakukan sebagai data
 * sensitif: disimpan sementara pada disk `local` (tidak dapat diakses publik),
 * dikirim sebagai unduhan, lalu dihapus setelah terkirim.
 */
class BackupController extends Controller
{
    /**
     * Jumlah baris yang diambil per batch saat menulis INSERT.
     */
    private const BATCH_SIZE = 200;

    /**
     * Guard terpusat: backup hanya untuk Super Admin.
     */
    private function ensureSuperAdmin(): void
    {
        if (! Auth::user() || ! Auth::user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang boleh mengunduh backup data.');
        }
    }

    /**
     * Buat dump SQL terkini lalu kirim sebagai unduhan.
     */
    public function download(): BinaryFileResponse|RedirectResponse
    {
        $this->ensureSuperAdmin();

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = (string) $connection->getDatabaseName();

        // Nama berkas harus aman untuk semua OS (`:` pada `:memory:` SQLite ilegal di Windows).
        $databaseLabel = preg_replace('/[^A-Za-z0-9_-]+/', '_', $database) ?? '';
        $databaseLabel = trim($databaseLabel, '_');

        if ($databaseLabel === '') {
            $databaseLabel = 'katalog';
        }

        $filename = 'backup-'.$databaseLabel
            .'-'.now()->format('Ymd_His').'.sql';
        $relativePath = 'backups/'.$filename;

        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');

        $absolutePath = $disk->path($relativePath);
        $handle = @fopen($absolutePath, 'wb');

        if ($handle === false) {
            return redirect()
                ->route('admin.dashboard')
                ->with('error', 'Berkas backup tidak dapat dibuat pada penyimpanan server.');
        }

        try {
            $pdo = $connection->getPdo();

            fwrite($handle, "-- Backup Database Katalog Lokal\n");
            fwrite($handle, '-- Dibuat: '.now()->toDateTimeString()."\n");
            fwrite($handle, '-- Driver: '.$driver."\n");
            fwrite($handle, "-- PERHATIAN: berkas ini memuat hash password. Simpan sebagai data sensitif (FR-21).\n\n");

            if ($this->isMySql($driver)) {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
                fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
            }

            foreach ($this->tableNames($connection, $driver) as $table) {
                fwrite($handle, "-- --------------------------------------------------\n");
                fwrite($handle, '-- Tabel `'.$table."`\n");
                fwrite($handle, "-- --------------------------------------------------\n");

                if ($this->isMySql($driver)) {
                    fwrite($handle, 'DROP TABLE IF EXISTS `'.$table."`;\n");
                }

                $definition = $this->tableDefinition($pdo, $driver, $table);
                if ($definition !== null) {
                    fwrite($handle, $definition.";\n");
                }

                $this->writeRows($handle, $pdo, $table);
                fwrite($handle, "\n");
            }

            if ($this->isMySql($driver)) {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            }
        } catch (Throwable $e) {
            fclose($handle);
            $disk->delete($relativePath);

            return redirect()
                ->route('admin.dashboard')
                ->with('error', 'Backup gagal dibuat: '.$e->getMessage());
        }

        fclose($handle);

        return response()
            ->download($absolutePath, $filename, ['Content-Type' => 'application/sql'])
            ->deleteFileAfterSend(true);
    }

    private function isMySql(string $driver): bool
    {
        return in_array($driver, ['mysql', 'mariadb'], true);
    }

    /**
     * Daftar nama tabel pada database aktif.
     *
     * @return array<int, string>
     */
    private function tableNames(Connection $connection, string $driver): array
    {
        $pdo = $connection->getPdo();

        if ($driver === 'sqlite') {
            return $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(PDO::FETCH_COLUMN);
        }

        if ($this->isMySql($driver)) {
            return $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        }

        if ($driver === 'pgsql') {
            return $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename")
                ->fetchAll(PDO::FETCH_COLUMN);
        }

        // Fallback driver-agnostik memakai schema builder Laravel.
        return array_values(array_filter(array_map(
            static fn ($table) => (string) ($table['name'] ?? ''),
            $connection->getSchemaBuilder()->getTables()
        )));
    }

    /**
     * Pernyataan DDL untuk satu tabel (dipakai saat restore).
     */
    private function tableDefinition(PDO $pdo, string $driver, string $table): ?string
    {
        $quoted = '`'.str_replace('`', '``', $table).'`';

        if ($this->isMySql($driver)) {
            $row = $pdo->query('SHOW CREATE TABLE '.$quoted)->fetch(PDO::FETCH_NUM);

            return isset($row[1]) ? rtrim((string) $row[1], ';') : null;
        }

        if ($driver === 'sqlite') {
            $statement = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?");
            $statement->execute([$table]);

            $sql = $statement->fetchColumn();

            return $sql ? rtrim((string) $sql, ';') : null;
        }

        return null;
    }

    /**
     * Tulis seluruh baris tabel sebagai pernyataan INSERT.
     *
     * @param  resource  $handle
     */
    private function writeRows($handle, PDO $pdo, string $table): void
    {
        $quoted = '`'.str_replace('`', '``', $table).'`';
        $offset = 0;

        do {
            $rows = $pdo->query(
                'SELECT * FROM '.$quoted.' ORDER BY 1 LIMIT '.self::BATCH_SIZE.' OFFSET '.$offset
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns = array_map(
                    static fn ($column) => '`'.str_replace('`', '``', (string) $column).'`',
                    array_keys($row)
                );

                $values = array_map(
                    static function ($value) use ($pdo) {
                        return $value === null ? 'NULL' : $pdo->quote((string) $value);
                    },
                    array_values($row)
                );

                fwrite(
                    $handle,
                    'INSERT INTO '.$quoted.' ('.implode(', ', $columns).') VALUES ('
                    .implode(', ', $values).");\n"
                );
            }

            $offset += self::BATCH_SIZE;
        } while (count($rows) === self::BATCH_SIZE);
    }
}
