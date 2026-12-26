<?php

use App\Models\User;

describe('offline workout app', function (): void {
    beforeEach(function (): void {
        $this->withoutVite();
    });

    it('keeps login and session details out of the public shell', function (): void {
        $this->get(route('log.index'))->assertRedirect(route('login'));

        $anonymous = $this->get(route('log.shell'))
            ->assertOk()
            ->assertSee('src="/pwa-register.js"', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('data-shell="'.route('log.shell', absolute: false).'"', false)
            ->assertDontSee('csrf-token')
            ->assertDontSee('name="_token"', false)
            ->assertDontSee('data-account')
            ->getContent();

        $member = User::factory()->create();
        $this->actingAs($member)->get(route('log.shell'))
            ->assertOk()
            ->assertDontSee($member->id)
            ->assertDontSee($member->email)
            ->assertDontSee(session()->token())
            ->assertContent($anonymous);
    });

    it('identifies a signed-out session so the app can lock the previous account', function (): void {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-signed-out', false)
            ->assertSee('src="/pwa-register.js"', false);
    });

    it('opens the logger from the home screen and disconnected fallback', function (): void {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $logger = route('log.index', absolute: false);

        expect($manifest['start_url'])->toBe($logger)
            ->and($manifest['display'])->toBe('standalone')
            ->and(array_column($manifest['icons'], 'sizes'))->toContain('192x192', '512x512');

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            expect($icon['sizes'])->toBe("{$width}x{$height}");
        }

        $this->get(route('offline'))
            ->assertOk()
            ->assertSee('href="'.$logger.'"', false)
            ->assertDontSee('csrf-token');
    });
});
