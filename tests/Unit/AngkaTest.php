<?php

namespace Tests\Unit;

use App\Support\Angka;
use PHPUnit\Framework\TestCase;

class AngkaTest extends TestCase
{
    public function test_format_ribuan_memakai_titik(): void
    {
        $this->assertSame('17.531', Angka::bulat(17531));
    }

    public function test_angka_besar_disingkat(): void
    {
        $this->assertSame('3,48 juta', Angka::singkat(3_483_198));
        $this->assertSame('Rp2,76 triliun', Angka::dengan(2_764_158_655_185, 'rupiah'));
        $this->assertSame('Rp6 miliar', Angka::dengan(6_000_000_000, 'rupiah'));
    }

    public function test_perubahan_persen(): void
    {
        $this->assertSame(10.0, Angka::perubahan(110, 100));
        $this->assertNull(Angka::perubahan(110, null));
        $this->assertNull(Angka::perubahan(110, 0));
    }
}
