<?php

declare(strict_types=1);

/*
 * plutovg_buffer, a binding addition. Its bytes are read through a surface made over its address with
 * plutovg_surface_create_for_address, which keeps the buffer alive while the surface lives.
 */

/** The buffer's bytes, as a surface over them copies them out. */
function pv_buffer_bytes(plutovg_buffer $buffer, int $width, int $height): string
{
    $surface = plutovg_surface_create_for_address(plutovg_buffer_get_data($buffer), $width, $height, $width * 4, $buffer);

    return plutovg_surface_get_data($surface, true);
}

it('allocates zeroed bytes of the size asked', function () {
    $buffer = plutovg_buffer_create(64);

    expect(plutovg_buffer_get_size($buffer))->toBe(64)
        ->and(plutovg_buffer_get_data($buffer))->toBeGreaterThan(0)
        ->and(pv_buffer_bytes($buffer, 4, 4))->toBe(str_repeat("\0", 64));
});

it('answers the same address for the life of the buffer', function () {
    $buffer = plutovg_buffer_create(16);
    $address = plutovg_buffer_get_data($buffer);
    plutovg_buffer_create(1 << 20);

    expect(plutovg_buffer_get_data($buffer))->toBe($address);
});

it('takes a converter\'s output at its address', function () {
    $surface = plutovg_surface_create(3, 1);
    $canvas = plutovg_canvas_create($surface);
    plutovg_canvas_set_rgba($canvas, 1, 0, 0, 1);
    plutovg_canvas_rect($canvas, 0, 0, 1, 1);
    plutovg_canvas_fill($canvas);
    plutovg_canvas_set_rgba($canvas, 1, 0, 0, 0.5);
    plutovg_canvas_rect($canvas, 1, 0, 1, 1);
    plutovg_canvas_fill($canvas);
    $buffer = plutovg_buffer_create(12);
    $address = plutovg_buffer_get_data($buffer);

    plutovg_convert_argb_to_rgba($address, plutovg_surface_get_data($surface), 3, 1, 12);

    expect(bin2hex(pv_buffer_bytes($buffer, 3, 1)))->toBe('ff0000ff' . 'ff000080' . '00000000');
});

it('refuses a size below 1 or above INT_MAX', function (int $size) {
    plutovg_buffer_create($size);
})->with([0, -1, 2147483648])->throws(ValueError::class, 'must be between 1 and 2147483647');

it('cannot be made, cloned or serialized from PHP', function () {
    $buffer = plutovg_buffer_create(4);

    expect(fn () => new ReflectionClass(plutovg_buffer::class))->not->toThrow(Throwable::class)
        ->and(fn () => clone $buffer)->toThrow(Error::class)
        ->and(fn () => serialize($buffer))->toThrow(Exception::class)
        ->and(fn () => $buffer->extra = 1)->toThrow(Error::class);
});
