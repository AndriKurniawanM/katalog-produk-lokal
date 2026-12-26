<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\WhatsAppNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductUpdateRequest extends FormRequest
{
    private const ALLOWED_SHOPEE_HOSTS = [
        'shopee.co.id',
        'www.shopee.co.id',
        'shope.ee',
        's.shopee.co.id',
        's.shopee.com',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function getTargetProduct(): ?Product
    {
        $product = $this->route('product');

        if ($product instanceof Product) {
            return $product;
        }

        if (is_numeric($product) || is_string($product)) {
            return Product::find($product);
        }

        return null;
    }

    protected function prepareForValidation(): void
    {
        $product = $this->getTargetProduct();

        // Jika user tidak mengisi WA baru, gunakan data lama dari database
        if ($this->has('whatsapp_number')) {
            $rawWa = $this->input('whatsapp_number');
            if ($rawWa !== null && trim((string) $rawWa) !== '') {
                $normalized = WhatsAppNormalizer::normalize((string) $rawWa);
                $this->merge([
                    'whatsapp_number' => $normalized ?? '__INVALID_PHONE__',
                ]);
            } else {
                $this->merge([
                    'whatsapp_number' => $product?->whatsapp_number,
                ]);
            }
        } else {
            $this->merge([
                'whatsapp_number' => $product?->whatsapp_number,
            ]);
        }

        // Jika user tidak mengisi Shopee baru, gunakan data lama dari database
        if (! $this->has('shopee_url') || trim((string) $this->input('shopee_url')) === '') {
            $this->merge([
                'shopee_url' => $product?->shopee_url,
            ]);
        }

        // Standarkan representasi status
        if ($this->has('status')) {
            $status = $this->input('status');
            $statusMap = [
                'Aktif' => 'active',
                'active' => 'active',
                'Draft' => 'draft',
                'draft' => 'draft',
                'Arsip' => 'archived',
                'archived' => 'archived',
            ];
            if (isset($statusMap[$status])) {
                $this->merge(['status' => $statusMap[$status]]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'business_group_id' => [
                'nullable',
                'integer',
                'exists:business_groups,id',
            ],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'whatsapp_number' => [
                'nullable',
                'string',
                'regex:/^628[1-9][0-9]{7,10}$/',
            ],
            'shopee_url' => ['nullable', 'string', 'url'],
            'status' => ['required', 'string', 'in:draft,active,archived'],
            'featured' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau sedang dinonaktifkan.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.numeric' => 'Harga produk harus berupa nilai numerik.',
            'price.min' => 'Harga produk tidak boleh negatif (minimal Rp0).',
            'image.file' => 'Foto produk harus berupa file yang valid.',
            'image.uploaded' => 'Foto gagal diunggah karena melebihi batas ukuran server. Perkecil foto hingga maksimal 5 MB, lalu simpan ulang.',
            'image.mimes' => 'Format foto harus berupa JPEG, JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto produk maksimal adalah 5 MB.',
            'whatsapp_number.regex' => 'Nomor WhatsApp tidak valid. Gunakan format nomor telepon Indonesia (contoh: 08123456789 atau 628123456789).',
            'shopee_url.url' => 'Format tautan Shopee tidak valid.',
            'status.required' => 'Status produk wajib dipilih.',
            'status.in' => 'Status produk tidak valid.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $product = $this->getTargetProduct();

                // 1. Cek Host Shopee jika diisi
                $shopeeUrl = $this->input('shopee_url');
                $shopeeValid = false;

                if (! empty($shopeeUrl)) {
                    $parts = parse_url((string) $shopeeUrl);
                    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                    $host = strtolower((string) ($parts['host'] ?? ''));

                    $hasCredentials = isset($parts['user']) || isset($parts['pass']);
                    $isAllowedHost = in_array($host, self::ALLOWED_SHOPEE_HOSTS, true);

                    if ($scheme !== 'https' || ! $isAllowedHost || $hasCredentials) {
                        $validator->errors()->add(
                            'shopee_url',
                            'URL Shopee harus menggunakan protokol HTTPS dan berasal dari domain resmi Shopee (shopee.co.id, shope.ee, s.shopee.co.id, s.shopee.com).'
                        );
                    } else {
                        $shopeeValid = true;
                    }
                }

                // 2. Cek apakah nomor WhatsApp valid
                $waValid = false;
                $waNumber = $this->input('whatsapp_number');
                if (! empty($waNumber) && $waNumber !== '__INVALID_PHONE__' && ! $validator->errors()->has('whatsapp_number')) {
                    $waValid = true;
                }

                // 3. Aturan Publikasi (SRS BR-11):
                // Jika status == 'Aktif' / 'active', WAJIB ada gambar (file baru atau gambar lama di DB)
                // DAN minimal satu kanal valid (WA valid atau Shopee valid).
                $status = $this->input('status');
                if ($status === 'active') {
                    $hasImage = $this->hasFile('image') || ! empty($product?->image);

                    if (! $hasImage) {
                        $validator->errors()->add('image', 'Produk berstatus Aktif wajib memiliki foto produk.');
                    }

                    if (! $waValid && ! $shopeeValid) {
                        $validator->errors()->add(
                            'status',
                            'Produk berstatus Aktif wajib memiliki minimal satu kanal pembelian yang valid (WhatsApp atau Shopee).'
                        );
                    }
                }
            },
        ];
    }
}
