<?php

namespace Tests\Unit\Services;

use App\Services\CubeService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CubeServiceTest extends TestCase
{
    /** 回転方向（CubeService の roll 値） */
    private const U = 0;

    private const D = 1;

    private const F = 2;

    private const B = 3;

    private const R = 4;

    private const L = 5;

    /** 各面の先頭インデックス（並び: U, L, F, R, B, D） */
    private const FACE_START = ['U' => 0, 'L' => 9, 'F' => 18, 'R' => 27, 'B' => 36, 'D' => 45];

    /** 各面のセンターのインデックス */
    private const CENTERS = [4, 13, 22, 31, 40, 49];

    /** roll 値 → 回転する面 */
    private const ROLL_TO_FACE = [0 => 'U', 1 => 'D', 2 => 'F', 3 => 'B', 4 => 'R', 5 => 'L'];

    /** roll 値 → 回転しても動かない反対側の面 */
    private const ROLL_TO_OPPOSITE = [0 => 'D', 1 => 'U', 2 => 'B', 3 => 'F', 4 => 'L', 5 => 'R'];

    private CubeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CubeService;
    }

    /**
     * roll() が指定した順番で値を返す CubeService の部分モックを作る
     *
     * @param  array<int, array{0: int, 1: int}>  $rolls
     */
    private function serviceWithRolls(array $rolls): CubeService
    {
        $mock = Mockery::mock(CubeService::class)->makePartial();
        $mock->shouldReceive('roll')->andReturn(...$rolls);

        return $mock;
    }

    /**
     * @param  array<int, string>  $colors
     * @return array<int, string>
     */
    private function face(array $colors, string $face): array
    {
        return array_slice($colors, self::FACE_START[$face], 9);
    }

    /**
     * @param  array<int, string>  $colors
     * @param  array<int, int>  $indexes
     * @return array<int, string>
     */
    private function pick(array $colors, array $indexes): array
    {
        return array_map(fn (int $i): string => $colors[$i], $indexes);
    }

    /**
     * スクランブルの手数（CubeService と同じ数え方: X2 は 2 手、X / X' は 1 手）
     *
     * @param  array<int, array{roll: int, times: int}>  $scramble
     */
    private function countMoves(array $scramble): int
    {
        return array_sum(array_map(fn (array $m): int => $m['times'] === 3 ? 1 : $m['times'], $scramble));
    }

    // ------------------------------------------------------------------
    // initColorArray
    // ------------------------------------------------------------------

    public function test_init_color_array_returns_solved_cube(): void
    {
        $colors = $this->service->initColorArray();

        $this->assertCount(54, $colors);
        $this->assertSame(array_fill(0, 9, 'white'), $this->face($colors, 'U'));
        $this->assertSame(array_fill(0, 9, 'orange'), $this->face($colors, 'L'));
        $this->assertSame(array_fill(0, 9, 'green'), $this->face($colors, 'F'));
        $this->assertSame(array_fill(0, 9, 'red'), $this->face($colors, 'R'));
        $this->assertSame(array_fill(0, 9, 'blue'), $this->face($colors, 'B'));
        $this->assertSame(array_fill(0, 9, 'yellow'), $this->face($colors, 'D'));
    }

    public function test_init_color_array_is_a_list(): void
    {
        $this->assertTrue(array_is_list($this->service->initColorArray()));
    }

    // ------------------------------------------------------------------
    // roll
    // ------------------------------------------------------------------

    public function test_roll_returns_direction_and_times_within_range(): void
    {
        for ($i = 0; $i < 500; $i++) {
            $result = $this->service->roll();

            $this->assertCount(2, $result);
            [$roll, $times] = $result;
            $this->assertIsInt($roll);
            $this->assertIsInt($times);
            $this->assertGreaterThanOrEqual(0, $roll);
            $this->assertLessThanOrEqual(5, $roll);
            $this->assertGreaterThanOrEqual(1, $times);
            $this->assertLessThanOrEqual(3, $times);
        }
    }

    public function test_roll_covers_all_directions_and_times(): void
    {
        $rolls = [];
        $times = [];
        for ($i = 0; $i < 2000; $i++) {
            [$r, $t] = $this->service->roll();
            $rolls[$r] = true;
            $times[$t] = true;
        }

        $this->assertEqualsCanonicalizing([0, 1, 2, 3, 4, 5], array_keys($rolls));
        $this->assertEqualsCanonicalizing([1, 2, 3], array_keys($times));
    }

    // ------------------------------------------------------------------
    // scrambleToTextArray
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function notationProvider(): array
    {
        $faces = ['U', 'D', 'F', 'B', 'R', 'L'];
        $cases = [];
        foreach ($faces as $roll => $face) {
            $cases["{$face}"] = [$roll, 1, $face];
            $cases["{$face}2"] = [$roll, 2, "{$face}2"];
            $cases["{$face}'"] = [$roll, 3, "{$face}'"];
        }

        return $cases;
    }

    #[DataProvider('notationProvider')]
    public function test_scramble_to_text_array_converts_each_move(int $roll, int $times, string $expected): void
    {
        $this->assertSame([$expected], $this->service->scrambleToTextArray([['roll' => $roll, 'times' => $times]]));
    }

    public function test_scramble_to_text_array_keeps_order(): void
    {
        $scramble = [
            ['roll' => self::R, 'times' => 1],
            ['roll' => self::U, 'times' => 1],
            ['roll' => self::R, 'times' => 3],
            ['roll' => self::U, 'times' => 3],
            ['roll' => self::F, 'times' => 2],
        ];

        $this->assertSame(['R', 'U', "R'", "U'", 'F2'], $this->service->scrambleToTextArray($scramble));
    }

    public function test_scramble_to_text_array_returns_empty_for_empty_scramble(): void
    {
        $this->assertSame([], $this->service->scrambleToTextArray([]));
    }

    // ------------------------------------------------------------------
    // cubeRotate: 回転ごとの具体的な動き
    // ------------------------------------------------------------------

    public function test_u_move_cycles_top_rows_of_side_faces(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::U, 1);

        // U（時計回り）: F ← R, R ← B, B ← L, L ← F
        $this->assertSame(array_fill(0, 3, 'red'), $this->pick($c, [18, 19, 20]));
        $this->assertSame(array_fill(0, 3, 'blue'), $this->pick($c, [27, 28, 29]));
        $this->assertSame(array_fill(0, 3, 'orange'), $this->pick($c, [36, 37, 38]));
        $this->assertSame(array_fill(0, 3, 'green'), $this->pick($c, [9, 10, 11]));
    }

    public function test_d_move_cycles_bottom_rows_of_side_faces(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::D, 1);

        // D（時計回り）: F ← L, R ← F, B ← R, L ← B
        $this->assertSame(array_fill(0, 3, 'orange'), $this->pick($c, [24, 25, 26]));
        $this->assertSame(array_fill(0, 3, 'green'), $this->pick($c, [33, 34, 35]));
        $this->assertSame(array_fill(0, 3, 'red'), $this->pick($c, [42, 43, 44]));
        $this->assertSame(array_fill(0, 3, 'blue'), $this->pick($c, [15, 16, 17]));
    }

    public function test_f_move_cycles_stickers_around_front_face(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::F, 1);

        // F（時計回り）: U下段 ← L右列, R左列 ← U下段, D上段 ← R左列, L右列 ← D上段
        $this->assertSame(array_fill(0, 3, 'orange'), $this->pick($c, [6, 7, 8]));
        $this->assertSame(array_fill(0, 3, 'white'), $this->pick($c, [27, 30, 33]));
        $this->assertSame(array_fill(0, 3, 'red'), $this->pick($c, [45, 46, 47]));
        $this->assertSame(array_fill(0, 3, 'yellow'), $this->pick($c, [11, 14, 17]));
    }

    public function test_b_move_cycles_stickers_around_back_face(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::B, 1);

        // B（時計回り）: U上段 ← R右列, L左列 ← U上段, D下段 ← L左列, R右列 ← D下段
        $this->assertSame(array_fill(0, 3, 'red'), $this->pick($c, [0, 1, 2]));
        $this->assertSame(array_fill(0, 3, 'white'), $this->pick($c, [9, 12, 15]));
        $this->assertSame(array_fill(0, 3, 'orange'), $this->pick($c, [51, 52, 53]));
        $this->assertSame(array_fill(0, 3, 'yellow'), $this->pick($c, [29, 32, 35]));
    }

    public function test_r_move_cycles_stickers_around_right_face(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::R, 1);

        // R（時計回り）: U右列 ← F右列, B左列 ← U右列, D右列 ← B左列, F右列 ← D右列
        $this->assertSame(array_fill(0, 3, 'green'), $this->pick($c, [2, 5, 8]));
        $this->assertSame(array_fill(0, 3, 'white'), $this->pick($c, [36, 39, 42]));
        $this->assertSame(array_fill(0, 3, 'blue'), $this->pick($c, [47, 50, 53]));
        $this->assertSame(array_fill(0, 3, 'yellow'), $this->pick($c, [20, 23, 26]));
    }

    public function test_l_move_cycles_stickers_around_left_face(): void
    {
        $c = $this->service->cubeRotate($this->service->initColorArray(), self::L, 1);

        // L（時計回り）: F左列 ← U左列, D左列 ← F左列, B右列 ← D左列, U左列 ← B右列
        $this->assertSame(array_fill(0, 3, 'white'), $this->pick($c, [18, 21, 24]));
        $this->assertSame(array_fill(0, 3, 'green'), $this->pick($c, [45, 48, 51]));
        $this->assertSame(array_fill(0, 3, 'yellow'), $this->pick($c, [38, 41, 44]));
        $this->assertSame(array_fill(0, 3, 'blue'), $this->pick($c, [0, 3, 6]));
    }

    // ------------------------------------------------------------------
    // cubeRotate: 全方向に共通する性質
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{int}>
     */
    public static function rollProvider(): array
    {
        return ['U' => [0], 'D' => [1], 'F' => [2], 'B' => [3], 'R' => [4], 'L' => [5]];
    }

    #[DataProvider('rollProvider')]
    public function test_rotated_face_turns_clockwise(int $roll): void
    {
        // 面内の各ステッカーに一意な印を付け、時計回りに 90° 動くことを確認する
        $colors = $this->service->initColorArray();
        $start = self::FACE_START[self::ROLL_TO_FACE[$roll]];
        for ($i = 0; $i < 9; $i++) {
            $colors[$start + $i] = "m{$i}";
        }

        $face = array_slice($this->service->cubeRotate($colors, $roll, 1), $start, 9);

        // 時計回り 90°: 新しい [r][c] = 旧 [2-c][r]
        $this->assertSame(['m6', 'm3', 'm0', 'm7', 'm4', 'm1', 'm8', 'm5', 'm2'], $face);
    }

    #[DataProvider('rollProvider')]
    public function test_opposite_face_and_centers_are_unchanged(int $roll): void
    {
        $colors = $this->service->initColorArray();
        // 反対側の面に印を付けておき、向きも含めて変化しないことを確認する
        $start = self::FACE_START[self::ROLL_TO_OPPOSITE[$roll]];
        for ($i = 0; $i < 9; $i++) {
            $colors[$start + $i] = "m{$i}";
        }

        foreach ([1, 2, 3] as $times) {
            $rotated = $this->service->cubeRotate($colors, $roll, $times);

            $this->assertSame(array_slice($colors, $start, 9), array_slice($rotated, $start, 9));
            $this->assertSame($this->pick($colors, self::CENTERS), $this->pick($rotated, self::CENTERS));
        }
    }

    #[DataProvider('rollProvider')]
    public function test_rotation_keeps_nine_stickers_of_each_color(int $roll): void
    {
        foreach ([1, 2, 3] as $times) {
            $counts = array_count_values($this->service->cubeRotate($this->service->initColorArray(), $roll, $times));

            ksort($counts);
            $this->assertSame(
                ['blue' => 9, 'green' => 9, 'orange' => 9, 'red' => 9, 'white' => 9, 'yellow' => 9],
                $counts
            );
        }
    }

    #[DataProvider('rollProvider')]
    public function test_rotation_is_a_permutation_of_stickers(int $roll): void
    {
        // 全ステッカーが一意な場合、回転後も 54 個すべてが 1 回ずつ現れる
        $colors = array_map(fn (int $i): string => "s{$i}", range(0, 53));

        $rotated = $this->service->cubeRotate($colors, $roll, 1);

        $this->assertCount(54, $rotated);
        $this->assertEqualsCanonicalizing($colors, $rotated);
        $this->assertNotSame($colors, $rotated);
    }

    #[DataProvider('rollProvider')]
    public function test_four_quarter_turns_return_to_original(int $roll): void
    {
        $colors = array_map(fn (int $i): string => "s{$i}", range(0, 53));

        $rotated = $colors;
        for ($i = 0; $i < 4; $i++) {
            $rotated = $this->service->cubeRotate($rotated, $roll, 1);
        }

        $this->assertSame($colors, $rotated);
    }

    #[DataProvider('rollProvider')]
    public function test_half_turn_equals_two_quarter_turns(int $roll): void
    {
        $colors = array_map(fn (int $i): string => "s{$i}", range(0, 53));

        $twice = $this->service->cubeRotate($this->service->cubeRotate($colors, $roll, 1), $roll, 1);

        $this->assertSame($twice, $this->service->cubeRotate($colors, $roll, 2));
    }

    #[DataProvider('rollProvider')]
    public function test_prime_turn_is_inverse_of_quarter_turn(int $roll): void
    {
        $colors = array_map(fn (int $i): string => "s{$i}", range(0, 53));

        $this->assertSame($colors, $this->service->cubeRotate($this->service->cubeRotate($colors, $roll, 1), $roll, 3));
        $this->assertSame($colors, $this->service->cubeRotate($this->service->cubeRotate($colors, $roll, 3), $roll, 1));
    }

    #[DataProvider('rollProvider')]
    public function test_rotation_does_not_modify_input_array(int $roll): void
    {
        $colors = $this->service->initColorArray();
        $copy = $colors;

        $this->service->cubeRotate($colors, $roll, 1);

        $this->assertSame($copy, $colors);
    }

    public function test_zero_times_returns_same_colors(): void
    {
        $colors = $this->service->initColorArray();

        $this->assertSame($colors, $this->service->cubeRotate($colors, self::R, 0));
    }

    public function test_unknown_roll_returns_same_colors(): void
    {
        $colors = array_map(fn (int $i): string => "s{$i}", range(0, 53));

        $this->assertSame($colors, $this->service->cubeRotate($colors, 6, 1));
        $this->assertSame($colors, $this->service->cubeRotate($colors, -1, 1));
    }

    // ------------------------------------------------------------------
    // scrambleToColorArray
    // ------------------------------------------------------------------

    public function test_scramble_to_color_array_with_empty_scramble_returns_solved_cube(): void
    {
        $this->assertSame($this->service->initColorArray(), $this->service->scrambleToColorArray([]));
    }

    public function test_scramble_to_color_array_applies_moves_in_order(): void
    {
        $scramble = [
            ['roll' => self::R, 'times' => 1],
            ['roll' => self::U, 'times' => 2],
            ['roll' => self::F, 'times' => 3],
        ];

        $expected = $this->service->initColorArray();
        foreach ($scramble as $move) {
            $expected = $this->service->cubeRotate($expected, $move['roll'], $move['times']);
        }

        $this->assertSame($expected, $this->service->scrambleToColorArray($scramble));
    }

    public function test_sexy_move_six_times_returns_to_solved(): void
    {
        // (R U R' U') を 6 回繰り返すと元に戻る
        $sexy = [
            ['roll' => self::R, 'times' => 1],
            ['roll' => self::U, 'times' => 1],
            ['roll' => self::R, 'times' => 3],
            ['roll' => self::U, 'times' => 3],
        ];
        $scramble = array_merge(...array_fill(0, 6, $sexy));

        $this->assertNotSame($this->service->initColorArray(), $this->service->scrambleToColorArray($sexy));
        $this->assertSame($this->service->initColorArray(), $this->service->scrambleToColorArray($scramble));
    }

    public function test_scramble_followed_by_inverse_returns_to_solved(): void
    {
        $scramble = [
            ['roll' => self::R, 'times' => 1],
            ['roll' => self::U, 'times' => 3],
            ['roll' => self::F, 'times' => 2],
            ['roll' => self::L, 'times' => 1],
            ['roll' => self::B, 'times' => 3],
            ['roll' => self::D, 'times' => 1],
        ];
        $inverse = array_map(
            fn (array $m): array => ['roll' => $m['roll'], 'times' => 4 - $m['times']],
            array_reverse($scramble)
        );

        $this->assertSame(
            $this->service->initColorArray(),
            $this->service->scrambleToColorArray(array_merge($scramble, $inverse))
        );
    }

    public function test_superflip_flips_all_edges_and_keeps_corners(): void
    {
        // スーパーフリップ: U R2 F B R B2 R U2 L B2 R U' D' R2 F R' L B2 U2 F2
        $notation = "U R2 F B R B2 R U2 L B2 R U' D' R2 F R' L B2 U2 F2";
        $faces = ['U' => self::U, 'D' => self::D, 'F' => self::F, 'B' => self::B, 'R' => self::R, 'L' => self::L];
        $scramble = array_map(function (string $token) use ($faces): array {
            $times = str_ends_with($token, '2') ? 2 : (str_ends_with($token, "'") ? 3 : 1);

            return ['roll' => $faces[$token[0]], 'times' => $times];
        }, explode(' ', $notation));

        $colors = $this->service->scrambleToColorArray($scramble);
        $solved = $this->service->initColorArray();

        foreach (self::FACE_START as $start) {
            // コーナーとセンターは揃ったまま、エッジはすべて別の色になる
            foreach ([0, 2, 4, 6, 8] as $i) {
                $this->assertSame($solved[$start + $i], $colors[$start + $i]);
            }
            foreach ([1, 3, 5, 7] as $i) {
                $this->assertNotSame($solved[$start + $i], $colors[$start + $i]);
            }
        }
    }

    // ------------------------------------------------------------------
    // flatColorsToCubeNet
    // ------------------------------------------------------------------

    public function test_flat_colors_to_cube_net_converts_solved_cube_to_hex(): void
    {
        $net = $this->service->flatColorsToCubeNet($this->service->initColorArray());

        $this->assertSame(['U', 'L', 'F', 'R', 'B', 'D'], array_keys($net));
        $this->assertSame(array_fill(0, 9, '#ffffff'), $net['U']);
        $this->assertSame(array_fill(0, 9, '#fc7109'), $net['L']);
        $this->assertSame(array_fill(0, 9, '#13872d'), $net['F']);
        $this->assertSame(array_fill(0, 9, '#e20017'), $net['R']);
        $this->assertSame(array_fill(0, 9, '#0341df'), $net['B']);
        $this->assertSame(array_fill(0, 9, '#ffd700'), $net['D']);
    }

    public function test_flat_colors_to_cube_net_slices_each_face_by_position(): void
    {
        $colors = $this->service->initColorArray();
        $colors[0] = 'red';     // U の 1 番目
        $colors[17] = 'white';  // L の 9 番目
        $colors[22] = 'yellow'; // F のセンター
        $colors[45] = 'blue';   // D の 1 番目

        $net = $this->service->flatColorsToCubeNet($colors);

        $this->assertSame('#e20017', $net['U'][0]);
        $this->assertSame('#ffffff', $net['L'][8]);
        $this->assertSame('#ffd700', $net['F'][4]);
        $this->assertSame('#0341df', $net['D'][0]);
        foreach ($net as $face) {
            $this->assertCount(9, $face);
            $this->assertTrue(array_is_list($face));
        }
    }

    public function test_flat_colors_to_cube_net_uses_gray_for_unknown_color(): void
    {
        $colors = $this->service->initColorArray();
        $colors[4] = 'purple';

        $net = $this->service->flatColorsToCubeNet($colors);

        $this->assertSame('#888888', $net['U'][4]);
        $this->assertSame('#ffffff', $net['U'][0]);
    }

    public function test_flat_colors_to_cube_net_with_short_array_returns_partial_faces(): void
    {
        $net = $this->service->flatColorsToCubeNet(array_fill(0, 9, 'white'));

        $this->assertSame(array_fill(0, 9, '#ffffff'), $net['U']);
        $this->assertSame([], $net['L']);
        $this->assertSame([], $net['D']);
    }

    // ------------------------------------------------------------------
    // scramble
    // ------------------------------------------------------------------

    public function test_scramble_has_configured_length(): void
    {
        foreach ([1, 5, 20, 28] as $length) {
            config(['cube.scramble.length' => $length]);

            for ($i = 0; $i < 50; $i++) {
                $moves = $this->countMoves($this->service->scramble());

                // X2 を 2 手として数えるため、最後の 1 手で 1 手分はみ出すことがある
                $this->assertGreaterThanOrEqual($length, $moves);
                $this->assertLessThanOrEqual($length + 1, $moves);
            }
        }
    }

    public function test_scramble_returns_empty_when_length_is_zero(): void
    {
        config(['cube.scramble.length' => 0]);

        $this->assertSame([], $this->service->scramble());
    }

    public function test_scramble_moves_have_valid_structure(): void
    {
        config(['cube.scramble.length' => 28]);

        foreach ($this->service->scramble() as $move) {
            $this->assertSame(['roll', 'times'], array_keys($move));
            $this->assertContains($move['roll'], [0, 1, 2, 3, 4, 5]);
            $this->assertContains($move['times'], [1, 2, 3]);
        }
    }

    public function test_scramble_never_repeats_same_face_consecutively(): void
    {
        config(['cube.scramble.length' => 28]);

        for ($n = 0; $n < 200; $n++) {
            $scramble = $this->service->scramble();
            for ($i = 1; $i < count($scramble); $i++) {
                $this->assertNotSame($scramble[$i - 1]['roll'], $scramble[$i]['roll']);
            }
        }
    }

    public function test_scramble_never_returns_to_same_face_across_opposite_face(): void
    {
        config(['cube.scramble.length' => 28]);

        for ($n = 0; $n < 200; $n++) {
            $scramble = $this->service->scramble();
            for ($i = 2; $i < count($scramble); $i++) {
                $sameAxis = intdiv($scramble[$i - 2]['roll'], 2) === intdiv($scramble[$i - 1]['roll'], 2);
                // 例: R L R のように同じ軸で元の面に戻る並びは出ない
                $this->assertFalse($sameAxis && $scramble[$i - 2]['roll'] === $scramble[$i]['roll']);
            }
        }
    }

    public function test_scramble_skips_same_face_as_previous_move(): void
    {
        config(['cube.scramble.length' => 2]);
        $service = $this->serviceWithRolls([
            [self::R, 1],
            [self::R, 3], // 直前と同じ面 → スキップ
            [self::U, 1],
        ]);

        $this->assertSame(
            [['roll' => self::R, 'times' => 1], ['roll' => self::U, 'times' => 1]],
            $service->scramble()
        );
    }

    public function test_scramble_skips_return_to_same_face_across_opposite_face(): void
    {
        config(['cube.scramble.length' => 3]);
        $service = $this->serviceWithRolls([
            [self::R, 1],
            [self::L, 1],
            [self::R, 1], // R L R → スキップ
            [self::U, 1],
        ]);

        $this->assertSame(
            [
                ['roll' => self::R, 'times' => 1],
                ['roll' => self::L, 'times' => 1],
                ['roll' => self::U, 'times' => 1],
            ],
            $service->scramble()
        );
    }

    public function test_scramble_allows_return_to_same_face_across_different_axis(): void
    {
        config(['cube.scramble.length' => 3]);
        $service = $this->serviceWithRolls([
            [self::R, 1],
            [self::U, 1],
            [self::R, 1], // R U R は軸が違うので許可
        ]);

        $this->assertSame(
            [
                ['roll' => self::R, 'times' => 1],
                ['roll' => self::U, 'times' => 1],
                ['roll' => self::R, 'times' => 1],
            ],
            $service->scramble()
        );
    }

    public function test_scramble_counts_half_turn_as_two_moves_and_prime_as_one(): void
    {
        config(['cube.scramble.length' => 4]);
        $service = $this->serviceWithRolls([
            [self::R, 2], // 2 手
            [self::U, 3], // 1 手
            [self::F, 1], // 1 手 → 合計 4 で終了
            [self::D, 1], // 使われない
        ]);

        $this->assertSame(
            [
                ['roll' => self::R, 'times' => 2],
                ['roll' => self::U, 'times' => 3],
                ['roll' => self::F, 'times' => 1],
            ],
            $service->scramble()
        );
    }

    public function test_scramble_can_exceed_length_by_one_with_final_half_turn(): void
    {
        config(['cube.scramble.length' => 2]);
        $service = $this->serviceWithRolls([
            [self::R, 1], // 1 手
            [self::U, 2], // 2 手 → 合計 3
        ]);

        $scramble = $service->scramble();

        $this->assertCount(2, $scramble);
        $this->assertSame(3, $this->countMoves($scramble));
    }

    // ------------------------------------------------------------------
    // getNotationAndCubeNet
    // ------------------------------------------------------------------

    public function test_get_notation_and_cube_net_builds_from_scramble(): void
    {
        config(['cube.scramble.length' => 4]);
        $service = $this->serviceWithRolls([
            [self::R, 1],
            [self::U, 1],
            [self::R, 3],
            [self::U, 3],
        ]);

        $result = $service->getNotationAndCubeNet();

        $expectedColors = $this->service->scrambleToColorArray([
            ['roll' => self::R, 'times' => 1],
            ['roll' => self::U, 'times' => 1],
            ['roll' => self::R, 'times' => 3],
            ['roll' => self::U, 'times' => 3],
        ]);

        $this->assertSame(['notation', 'cube_net'], array_keys($result));
        $this->assertSame("R U R' U'", $result['notation']);
        $this->assertSame($this->service->flatColorsToCubeNet($expectedColors), $result['cube_net']);
    }

    public function test_get_notation_and_cube_net_returns_consistent_random_result(): void
    {
        config(['cube.scramble.length' => 20]);

        for ($n = 0; $n < 20; $n++) {
            $result = $this->service->getNotationAndCubeNet();

            $tokens = explode(' ', $result['notation']);
            foreach ($tokens as $token) {
                $this->assertMatchesRegularExpression("/^[UDFBRL](2|')?$/", $token);
            }

            // 記号を逆算して適用した結果が展開図と一致する
            $faces = ['U' => self::U, 'D' => self::D, 'F' => self::F, 'B' => self::B, 'R' => self::R, 'L' => self::L];
            $scramble = array_map(fn (string $t): array => [
                'roll' => $faces[$t[0]],
                'times' => str_ends_with($t, '2') ? 2 : (str_ends_with($t, "'") ? 3 : 1),
            ], $tokens);
            $this->assertSame(
                $this->service->flatColorsToCubeNet($this->service->scrambleToColorArray($scramble)),
                $result['cube_net']
            );

            // センターは常に初期状態のまま
            $this->assertSame('#ffffff', $result['cube_net']['U'][4]);
            $this->assertSame('#fc7109', $result['cube_net']['L'][4]);
            $this->assertSame('#13872d', $result['cube_net']['F'][4]);
            $this->assertSame('#e20017', $result['cube_net']['R'][4]);
            $this->assertSame('#0341df', $result['cube_net']['B'][4]);
            $this->assertSame('#ffd700', $result['cube_net']['D'][4]);
        }
    }
}
