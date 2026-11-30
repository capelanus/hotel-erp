<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Los contadores del menú (noches guardadas por vencer, Migraciones,
        // etc.) los calcula App\Support\MenuPrincipal.

        Blade::directive('vite', function ($expression) {
            $hotFile = public_path('hot');

            // En dev con Vite corriendo (existe public/hot)
            if (file_exists($hotFile)) {
                $hotUrl = rtrim(file_get_contents($hotFile));
                $files = eval("return $expression;");
                $html = "<script type=\"module\" src=\"{$hotUrl}/@vite/client\"></script>\n";
                foreach ((array)$files as $file) {
                    $html .= "<script type=\"module\" src=\"{$hotUrl}/{$file}\"></script>\n";
                }
                return $html;
            }

            // En producción: leer del manifest
            $manifestPath = public_path('build/manifest.json');
            if (!file_exists($manifestPath)) return '';

            $manifest = json_decode(file_get_contents($manifestPath), true);
            $files = eval("return $expression;");
            $html = '';
            foreach ((array)$files as $file) {
                if (isset($manifest[$file]['file'])) {
                    $f = $manifest[$file]['file'];
                    if (str_ends_with($f, '.css')) {
                        $html .= "<link rel=\"stylesheet\" href=\"/build/{$f}\">\n";
                    } else {
                        $html .= "<script type=\"module\" src=\"/build/{$f}\"></script>\n";
                    }
                }
                if (isset($manifest[$file]['css'])) {
                    foreach ($manifest[$file]['css'] as $css) {
                        $html .= "<link rel=\"stylesheet\" href=\"/build/{$css}\">\n";
                    }
                }
            }
            return $html;
        });
    }
}
