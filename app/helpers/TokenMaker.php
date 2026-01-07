<?php

namespace App\helpers;

class TokenMaker
{
    public static function make()
    {
        return bin2hex(random_bytes(15));
    }     
}
