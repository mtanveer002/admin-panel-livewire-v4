<?php

if (! function_exists('toast')) {
    function toast(): \App\Helpers\Toast
    {
        return new \App\Helpers\Toast();
    }
}
