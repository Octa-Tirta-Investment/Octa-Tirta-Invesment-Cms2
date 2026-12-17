<?php

namespace Tests\Unit;

use App\Support\Contacts;
use PHPUnit\Framework\TestCase;

class ContactsTest extends TestCase
{
    public function test_nomor_awalan_nol_dinormalkan_ke_62(): void
    {
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('0815-188-4883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('0815 188 4883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('08151884883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('0815.188.4883'));
    }

    public function test_nomor_plus_62_dan_62_dinormalkan_ke_62(): void
    {
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('+62 815 188 4883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('+62-815-188-4883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('628151884883'));
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('(0815) 188-4883'));
    }

    public function test_nomor_tanpa_nol_depan_dianggap_nomor_lokal(): void
    {
        $this->assertSame('628151884883', Contacts::normalizeWhatsApp('8151884883'));
    }

    public function test_nomor_tidak_valid_menghasilkan_null(): void
    {
        $this->assertNull(Contacts::normalizeWhatsApp(null));
        $this->assertNull(Contacts::normalizeWhatsApp(''));
        $this->assertNull(Contacts::normalizeWhatsApp('   '));
        $this->assertNull(Contacts::normalizeWhatsApp('abc'));
        $this->assertNull(Contacts::normalizeWhatsApp('0812'));           // terlalu pendek
        $this->assertNull(Contacts::normalizeWhatsApp('021 555 1234'));   // telepon rumah, bukan seluler 08
        $this->assertNull(Contacts::normalizeWhatsApp('62812345678901234')); // terlalu panjang
    }

    public function test_tautan_whatsapp_dan_email_dan_youtube(): void
    {
        $this->assertSame('https://wa.me/628151884883', Contacts::whatsappLink('0815-188-4883'));
        $this->assertSame('https://wa.me/628151884883', Contacts::whatsappLink('+62 815 188 4883'));
        $this->assertNull(Contacts::whatsappLink(''));

        $this->assertSame(
            'https://mail.google.com/mail/?view=cm&fs=1&to=office@octa818.com',
            Contacts::emailLink('office@octa818.com'),
        );
        $this->assertNull(Contacts::emailLink('   '));

        $this->assertSame('https://youtube.com', Contacts::youtubeUrl('https://youtube.com'));
        $this->assertNull(Contacts::youtubeUrl(''));
        $this->assertNull(Contacts::youtubeUrl('   '));
    }
}
