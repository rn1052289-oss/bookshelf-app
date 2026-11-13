<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleBooksService
{
    /**
     * ISBNからGoogle Books APIで書籍を検索する。
     *
     * 外部APIの応答待ちで画面が止まらないようタイムアウトを設け、
     * 見つかった書籍は同じISBNで何度もAPIを呼ばないよう1日キャッシュする。
     * 見つからなかった場合（null）と通信エラーはキャッシュしない。
     */
    public function searchByIsbn(string $isbn): ?array
    {
        return Cache::remember(
            "google_books:isbn:{$isbn}",
            now()->addDay(),
            function () use ($isbn): ?array {
                $response = Http::connectTimeout(3)
                    ->timeout(5)
                    ->get(
                        config('services.google_books.base_url').'/volumes',
                        [
                            'q' => "isbn:{$isbn}",
                            'key' => config('services.google_books.api_key'),
                            'maxResults' => 1,
                        ]
                    );

                $response->throw();

                return $response->json('items.0');
            }
        );
    }
}
