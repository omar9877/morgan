<?php

namespace Tests\Unit;

use App\Support\HtmlSeguro;
use PHPUnit\Framework\TestCase;

class HtmlSeguroTest extends TestCase
{
    public function test_conserva_el_formato_basico(): void
    {
        $this->assertSame('<p>Audífono <strong>integral</strong></p>', HtmlSeguro::limpiar('<p>Audífono <strong>integral</strong></p>'));
        $this->assertSame('<ul><li>Uno</li></ul>', HtmlSeguro::limpiar('<ul><li>Uno</li></ul>'));
    }

    public function test_elimina_scripts_eventos_e_iframes(): void
    {
        $limpio = HtmlSeguro::limpiar('<p onclick="alert(1)">Hola</p><script>alert(2)</script><iframe src="//x"></iframe><img src=x onerror=alert(3)>');

        $this->assertSame('<p>Hola</p>', $limpio);
    }

    public function test_bloquea_enlaces_javascript_y_asegura_los_externos(): void
    {
        $limpio = HtmlSeguro::limpiar('<a href="javascript:alert(1)">mal</a><a href="https://ejemplo.com">bien</a>');

        $this->assertStringNotContainsString('javascript:', $limpio);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $limpio);
    }

    public function test_texto_vacio(): void
    {
        $this->assertSame('', HtmlSeguro::limpiar(null));
        $this->assertSame('', HtmlSeguro::limpiar('   '));
    }
}
