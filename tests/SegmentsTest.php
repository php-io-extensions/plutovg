<?php

declare(strict_types=1);

/*
 * plutovg_path_append_segments, a binding addition. The expected path is the one the path calls build.
 * The memory is a surface made by plutovg_surface_create_for_data, whose copy of the bytes
 * plutovg_surface_get_data() gives the address of; the surface outlives the call that reads it.
 */

/** @return array{int, int, int, int, list<plutovg_surface>} kinds address, segments, numbers address, count, what keeps the memory */
function pv_test_segments(string $kinds, array $numbers): array
{
    $hold = [];
    $address = function (string $bytes) use (&$hold): int {
        if ($bytes === '') {
            return 0;
        }
        // rows of at most 1024 pixels, within the sides a surface may have
        $width = min(1024, intdiv(strlen($bytes) + 3, 4));
        $height = intdiv(strlen($bytes) + $width * 4 - 1, $width * 4);
        $bytes .= str_repeat("\0", $width * 4 * $height - strlen($bytes));
        $surface = plutovg_surface_create_for_data($bytes, $width, $height, $width * 4);
        $hold[] = $surface;

        return plutovg_surface_get_data($surface);
    };

    return [$address($kinds), strlen($kinds), $address($numbers === [] ? '' : pack('d*', ...$numbers)), count($numbers), $hold];
}

/** A path's elements, each a header [command, length] or a point [x, y]. */
function pv_test_elements(plutovg_path $path): array
{
    plutovg_path_get_elements($path, $elements);

    return array_map(fn (plutovg_path_element $e): array => $e->header !== null ? [$e->header->command, $e->header->length] : [$e->point->x, $e->point->y], $elements ?? []);
}

it('builds what the path calls build, for every kind of segment', function (): void {
    $wanted = plutovg_path_create();
    plutovg_path_move_to($wanted, 1, 2);
    plutovg_path_line_to($wanted, 3, 4);
    plutovg_path_quad_to($wanted, 5, 6, 7, 8);
    plutovg_path_cubic_to($wanted, 9, 10, 11, 12, 13, 14);
    plutovg_path_close($wanted);
    plutovg_path_move_to($wanted, 15.5, -16.25);
    plutovg_path_line_to($wanted, 0.1, 1e-7);

    $path = plutovg_path_create();
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments('MLQCZML', [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15.5, -16.25, 0.1, 1e-7]);
    plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count);

    expect(pv_test_elements($path))->toBe(pv_test_elements($wanted));
    plutovg_path_get_current_point($path, $x, $y);
    plutovg_path_get_current_point($wanted, $wx, $wy);
    expect([$x, $y])->toBe([$wx, $wy])
        ->and(plutovg_path_length($path))->toBe(plutovg_path_length($wanted));
});

it('starts an empty path where the path calls start it', function (): void {
    $wanted = plutovg_path_create();
    plutovg_path_close($wanted);
    plutovg_path_quad_to($wanted, 1, 2, 3, 4);
    plutovg_path_close($wanted);

    $path = plutovg_path_create();
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments('ZQZ', [1, 2, 3, 4]);
    plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count);

    expect(pv_test_elements($path))->toBe(pv_test_elements($wanted));
});

it('appends after what the path holds', function (): void {
    $path = plutovg_path_create();
    plutovg_path_add_rect($path, 0, 0, 10, 5);
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments('LZ', [20, 30]);
    plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count);

    $wanted = plutovg_path_create();
    plutovg_path_add_rect($wanted, 0, 0, 10, 5);
    plutovg_path_line_to($wanted, 20, 30);
    plutovg_path_close($wanted);

    expect(pv_test_elements($path))->toBe(pv_test_elements($wanted));
});

it('grows a path past its capacity', function (): void {
    $path = plutovg_path_create();
    $numbers = [];
    for ($i = 0; $i < 5000; $i++) {
        array_push($numbers, $i, 0, $i, 1, $i + 1, 1);
    }
    [$kinds, $segments, $address, $count, $hold] = pv_test_segments('M'.str_repeat('C', 5000), [0, 0, ...$numbers]);
    plutovg_path_append_segments($path, $kinds, $segments, $address, $count);

    expect(plutovg_path_get_elements($path, $elements))->toBe(20002);
    $box = new plutovg_rect();
    plutovg_path_extents($path, $box, false);
    expect([$box->x, $box->w])->toBe([0.0, 5000.0]);
});

it('does nothing with no segment', function (): void {
    $path = plutovg_path_create();
    plutovg_path_move_to($path, 1, 1);
    plutovg_path_append_segments($path, 0, 0, 0, 0);

    expect(plutovg_path_get_elements($path, $elements))->toBe(2);
});

it('refuses what it cannot read, and leaves the path as it was', function (string $letters, array $given, string $says): void {
    $path = plutovg_path_create();
    plutovg_path_move_to($path, 1, 1);
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments($letters, $given);

    expect(fn () => plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count))->toThrow(ValueError::class, $says)
        ->and(plutovg_path_get_elements($path, $elements))->toBe(2);
})->with([
    'a kind that is none of the five' => ['LA', [1, 2], 'segment 1 is byte 65'],
    'too few numbers' => ['LC', [1, 2, 3, 4], 'segment 1 needs more than the 4 given'],
    'too many numbers' => ['L', [1, 2, 3, 4], 'they take 2, 4 given'],
    'numbers with no segment' => ['', [1, 2], 'they take 0, 2 given'],
]);

it('refuses more elements than a path may reserve, and leaves the path as it was', function (): void {
    $path = plutovg_path_create();
    plutovg_path_move_to($path, 1, 1);
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments(str_repeat('Z', 1 << 23), []);

    expect(fn () => plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count))->toThrow(ValueError::class, 'must not grow the path past 16777216 elements')
        ->and(plutovg_path_get_elements($path, $elements))->toBe(2);
});

it('refuses to grow a path already past the bound, and leaves it as it was', function (): void {
    // doubled with add_path to 2^24 elements, then a move to: past the bound by the path calls alone
    $path = plutovg_path_create();
    plutovg_path_move_to($path, 0, 0);
    for ($i = 0; $i < 23; $i++) {
        plutovg_path_add_path($path, plutovg_path_clone($path), null);
    }
    plutovg_path_move_to($path, 7, 7);
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments('L', [1, 2]);

    expect(fn () => plutovg_path_reserve($path, 1))->toThrow(ValueError::class)
        ->and(fn () => plutovg_path_append_segments($path, $kinds, $segments, $numbers, $count))->toThrow(ValueError::class, 'must not grow the path past 16777216 elements (it holds 16777218)');
    plutovg_path_get_current_point($path, $x, $y);
    expect([$x, $y])->toBe([7.0, 7.0]);

    // what adds nothing changes nothing, and is not refused
    plutovg_path_append_segments($path, 0, 0, 0, 0);
    plutovg_path_get_current_point($path, $x, $y);
    expect([$x, $y])->toBe([7.0, 7.0]);
    plutovg_path_destroy($path);
});

it('refuses a null address and a negative size', function (): void {
    $path = plutovg_path_create();
    plutovg_path_move_to($path, 1, 1);
    [$kinds, $segments, $numbers, $count, $hold] = pv_test_segments('L', [1, 2]);

    expect(fn () => plutovg_path_append_segments($path, 0, 1, $numbers, 2))->toThrow(ValueError::class)
        ->and(fn () => plutovg_path_append_segments($path, $kinds, 1, 0, 2))->toThrow(ValueError::class)
        ->and(fn () => plutovg_path_append_segments($path, $kinds, -1, $numbers, 2))->toThrow(ValueError::class)
        ->and(fn () => plutovg_path_append_segments($path, $kinds, 1, $numbers, -2))->toThrow(ValueError::class)
        ->and(plutovg_path_get_elements($path, $elements))->toBe(2);
});

it('refuses a path that was destroyed', function (): void {
    $path = plutovg_path_create();
    plutovg_path_destroy($path);

    expect(fn () => plutovg_path_append_segments($path, 0, 0, 0, 0))->toThrow(ValueError::class);
});
