<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DocsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'TıklaAl Pazaryeri REST API v1',
                'version' => '1.0.0',
                'description' => 'Laravel 13 + Sanctum Bearer token tabanlı çok satıcılı e-ticaret REST API dokümantasyonu.',
            ],
            'servers' => [
                ['url' => url('/api/v1'), 'description' => 'Aktif Sunucu'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Personal Access Token',
                    ],
                ],
            ],
            'paths' => [
                '/auth/login' => [
                    'post' => [
                        'summary' => 'Giriş yap ve Bearer token al (5 istek/dk rate limit)',
                        'tags' => ['Auth'],
                    ],
                ],
                '/auth/register' => [
                    'post' => [
                        'summary' => 'Yeni müşteri kaydı oluştur ve Bearer token al',
                        'tags' => ['Auth'],
                    ],
                ],
                '/auth/me' => [
                    'get' => [
                        'summary' => 'Giriş yapmış kullanıcı bilgisini getir',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Auth'],
                    ],
                ],
                '/auth/logout' => [
                    'post' => [
                        'summary' => 'Aktif Bearer tokenı iptal et',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Auth'],
                    ],
                ],
                '/products' => [
                    'get' => [
                        'summary' => 'Sayfalanmış ürün listesi (yazım hatasına toleranslı ?q=, filtreleme, sıralama)',
                        'tags' => ['Catalog'],
                    ],
                ],
                '/products/{slug}' => [
                    'get' => [
                        'summary' => 'Ürün detayını varyantlarıyla birlikte getir',
                        'tags' => ['Catalog'],
                    ],
                ],
                '/categories' => [
                    'get' => [
                        'summary' => 'Önbellekli (cached) kategori ağacını getir',
                        'tags' => ['Catalog'],
                    ],
                ],
                '/cart' => [
                    'get' => [
                        'summary' => 'Müşteri sepetini satıcı grupları, kargo ve indirimle getir',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Cart'],
                    ],
                ],
                '/cart/items' => [
                    'post' => [
                        'summary' => 'Sepete varyant ekle (stok kontrolü ile)',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Cart'],
                    ],
                ],
                '/cart/items/{cartItem}' => [
                    'patch' => [
                        'summary' => 'Sepet kalemi adedini güncelle',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Cart'],
                    ],
                    'delete' => [
                        'summary' => 'Sepetten kalem sil',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Cart'],
                    ],
                ],
                '/orders' => [
                    'get' => [
                        'summary' => 'Müşterinin sayfalanmış sipariş ve alt sipariş listesi',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Orders'],
                    ],
                ],
                '/orders/{orderNumber}' => [
                    'get' => [
                        'summary' => 'Tekil sipariş detayı (OrderPolicy korumalı)',
                        'security' => [['bearerAuth' => []]],
                        'tags' => ['Orders'],
                    ],
                ],
            ],
        ]);
    }
}
