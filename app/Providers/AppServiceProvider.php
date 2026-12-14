<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Validator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
         Paginator::useBootstrap();

        // Validation wording (lang/en/validation.php): file limits in MB, file types as people know them.
        Validator::replacer('max', function ($message, $attribute, $rule, $parameters) {
            $mb = round(((float) ($parameters[0] ?? 0)) / 1024, 1);
            return str_replace([':max', ':mb'], [$parameters[0] ?? '', rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.')], $message);
        });
        $types = function ($message, $attribute, $rule, $parameters) {
            $names = ['jpg' => 'JPG', 'jpeg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP', 'gif' => 'GIF', 'pdf' => 'PDF',
                'xlsx' => 'Excel', 'xls' => 'Excel', 'csv' => 'CSV', 'doc' => 'Word', 'docx' => 'Word'];
            $list = array_values(array_unique(array_map(
                fn ($t) => $names[strtolower(trim(str_contains($t, '/') ? substr($t, strpos($t, '/') + 1) : $t))] ?? strtoupper(trim($t)),
                $parameters
            )));
            $last = array_pop($list);
            $text = $list ? implode(', ', $list) . ' or ' . $last : (string) $last;
            return str_replace(':types', (preg_match('/^[AEIO]/', $text) ? 'an ' : 'a ') . $text . ' file', $message);
        };
        Validator::replacer('mimes', $types);
        Validator::replacer('mimetypes', $types);
         
    }
}
