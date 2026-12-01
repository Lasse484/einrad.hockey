<?php

namespace e2e;

use Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormularEscapingTest extends TestCase
{
    private const PAYLOAD = '"><script>alert(1)</script>';

    public static function provideFormulare(): array
    {
        return [
            'Login Ligaleitung' => ['/login.php', ['loginname' => self::PAYLOAD, 'passwort' => 'x', 'login' => '1']],
            'Login Teamcenter' => ['/teamcenter/tc_login.php', ['teamname' => self::PAYLOAD, 'passwort' => 'x', 'login' => '1']],
            'Kontaktformular' => ['/liga/kontakt.php', ['name' => self::PAYLOAD, 'betreff' => self::PAYLOAD, 'text' => self::PAYLOAD]],
            'Ligakarte' => ['/liga/ligakarte.php', ['name' => self::PAYLOAD, 'ort' => self::PAYLOAD, 'kontakt' => self::PAYLOAD]],
        ];
    }

    #[DataProvider('provideFormulare')]
    public function testAbgeschickteWerteWerdenEscaped(string $pfad, array $post): void
    {
        $ch = curl_init(Env::BASE_URL . $pfad);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $html = (string) curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertSame(200, $httpCode, "$pfad ist nicht erreichbar.");
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html, "$pfad gibt Formularwerte ungefiltert aus.");
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html, "$pfad zeigt den Formularwert nicht mehr an.");
    }
}
