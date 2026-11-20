<?php

namespace Tests\Feature\Api;

use App\Services\CubeService;
use Mockery\MockInterface;
use Tests\TestCase;

class CubeScrambleApiTest extends TestCase
{
    private const URI = '/api/cube/scramble';

    public function test_route_is_named(): void
    {
        $this->assertSame(url(self::URI), route('api.cube.scramble'));
    }

    public function test_returns_notation_and_cube_net(): void
    {
        $response = $this->postJson(self::URI);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure([
            'notation',
            'cube_net' => ['U', 'L', 'F', 'R', 'B', 'D'],
        ]);
        $this->assertSame(['notation', 'cube_net'], array_keys($response->json()));
    }

    public function test_notation_uses_wca_symbols(): void
    {
        $notation = $this->postJson(self::URI)->json('notation');

        $this->assertIsString($notation);
        foreach (explode(' ', $notation) as $token) {
            $this->assertMatchesRegularExpression("/^[UDFBRL](2|')?$/", $token);
        }
    }

    public function test_notation_length_follows_config(): void
    {
        config(['cube.scramble.length' => 10]);

        $notation = $this->postJson(self::URI)->json('notation');

        $moves = array_sum(array_map(
            fn (string $t): int => str_ends_with($t, '2') ? 2 : 1,
            explode(' ', $notation)
        ));
        $this->assertGreaterThanOrEqual(10, $moves);
        $this->assertLessThanOrEqual(11, $moves);
    }

    public function test_cube_net_has_nine_hex_colors_per_face(): void
    {
        $cubeNet = $this->postJson(self::URI)->json('cube_net');

        $all = [];
        foreach (['U', 'L', 'F', 'R', 'B', 'D'] as $face) {
            $this->assertCount(9, $cubeNet[$face]);
            foreach ($cubeNet[$face] as $hex) {
                $this->assertContains($hex, ['#ffffff', '#fc7109', '#13872d', '#e20017', '#0341df', '#ffd700']);
                $all[] = $hex;
            }
        }

        // 各色はちょうど 9 枚ずつ
        $this->assertSame([9, 9, 9, 9, 9, 9], array_values(array_count_values($all)));
    }

    public function test_returns_data_from_cube_service(): void
    {
        $cubeNet = [
            'U' => array_fill(0, 9, '#ffffff'),
            'L' => array_fill(0, 9, '#fc7109'),
            'F' => array_fill(0, 9, '#13872d'),
            'R' => array_fill(0, 9, '#e20017'),
            'B' => array_fill(0, 9, '#0341df'),
            'D' => array_fill(0, 9, '#ffd700'),
        ];
        $this->mock(CubeService::class, function (MockInterface $mock) use ($cubeNet): void {
            $mock->shouldReceive('getNotationAndCubeNet')->once()->andReturn([
                'notation' => "R U R' U'",
                'cube_net' => $cubeNet,
            ]);
        });

        $this->postJson(self::URI)
            ->assertOk()
            ->assertExactJson([
                'notation' => "R U R' U'",
                'cube_net' => $cubeNet,
            ]);
    }

    public function test_returns_different_scramble_each_time(): void
    {
        $notations = [];
        for ($i = 0; $i < 5; $i++) {
            $notations[] = $this->postJson(self::URI)->json('notation');
        }

        $this->assertGreaterThan(1, count(array_unique($notations)));
    }

    public function test_does_not_require_csrf_token(): void
    {
        // API ルートは web ミドルウェアグループ外のため、CSRF トークンなしで POST できる
        $this->post(self::URI)->assertOk();
    }

    public function test_rejects_get_request(): void
    {
        $this->getJson(self::URI)->assertStatus(405);
    }
}
