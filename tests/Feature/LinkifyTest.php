<?php

namespace Tests\Feature;

use Tests\TestCase;

class LinkifyTest extends TestCase
{
    public function test_links_become_clickable_and_html_is_escaped(): void
    {
        $o = linkify("اقرأ https://www.men.gov.ma/Annonce_01 \n<script>x</script> www.a.ma/p.pdf.");
        $this->assertStringContainsString('<a href="https://www.men.gov.ma/Annonce_01"', $o);
        $this->assertStringContainsString('target="_blank"', $o);
        $this->assertStringContainsString('<a href="https://www.a.ma/p.pdf"', $o);
        $this->assertStringNotContainsString('<script>', $o);
        $this->assertStringContainsString('<br', $o);
    }
}
