<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Factory;
use PHPOpenSourceSaver\JWTAuth\Providers\Storage\Illuminate;

/**
 * Menyimpan daftar hitam JWT di store cache tersendiri, sehingga
 * `cache:clear` dan `optimize:clear` tidak menghidupkan lagi token yang dicabut.
 */
class JwtBlacklistStorage extends Illuminate
{
    public function __construct(Factory $cache)
    {
        parent::__construct($cache->store('jwt_blacklist'));
    }
}
