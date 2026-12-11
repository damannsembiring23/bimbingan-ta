<?php

namespace Tests\Feature;

use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;

/**
 * Nama method publik komponen tidak boleh sama dengan fungsi bawaan $wire di browser
 * (mis. "call", "set", "get", "watch"). Bila sama, tombol wire:click memanggil fungsi Livewire,
 * bukan method kita, dan muncul error "Public method [...] not found".
 */
class LivewireMethodNameTest extends KampusTestCase
{
    // Daftar alias $wire di livewire.js (Livewire 4). Nama-nama ini tidak boleh dipakai untuk method publik.
    private const RESERVED = ['on', 'el', 'id', 'js', 'get', 'set', 'refs', 'call', 'hook', 'watch', 'dirty', 'effect', 'commit',
        'errors', 'island', 'upload', 'entangle', 'dispatch', 'intercept', 'interceptAction', 'interceptMessage', 'interceptRequest',
        'dispatchTo', 'dispatchSelf', 'dispatchEl', 'dispatchRef', 'removeUpload', 'cancelUpload', 'uploadMultiple'];

    public function test_tidak_ada_method_komponen_yang_memakai_nama_cadangan_livewire(): void
    {
        $bad = [];
        foreach (Finder::create()->files()->in(app_path('Livewire'))->name('*.php') as $file) {
            $class = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            if (! class_exists($class)) {
                continue;
            }
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class === $class && in_array($method->name, self::RESERVED, true)) {
                    $bad[] = "{$class}::{$method->name}()";
                }
            }
        }

        $this->assertSame([], $bad, 'Ganti nama method berikut: '.implode(', ', $bad));
    }
}
