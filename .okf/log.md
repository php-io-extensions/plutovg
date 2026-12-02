# Log

- 2026-12-02: addition `plutovg_buffer` with `plutovg_buffer_create()`, `plutovg_buffer_get_data()` and `plutovg_buffer_get_size()`: zeroed native bytes, an address stable for the object's life, freed when it goes, for a converter's destination; size checked 1..INT_MAX, an Error when the allocation fails. Pest 84 passed on NTS and ZTS; `--one` clean for all five variants of the three, on both builds (sweep gained a value for the class).
- 2026-11-30: removed `plutovg_surface_blend_colour()`, `plutovg_surface_blend_ramp()` and the `PLUTOVG_MEMORY_*` constants they took, with BlendTest and their sweep exclusion: they blended with another package's arithmetic, not PlutoVG's.
- 2026-11-30: `plutovg_path_append_segments()` refuses to grow a path the path calls already took past 2^24 elements (the bound's room is 0 there, not a wrapped size); an append that adds nothing is no change and not refused. Pest 82 passed on NTS and ZTS; `--one` clean for all five variants.
- 2026-11-30: addition `plutovg_path_append_segments()`: segment letters M L Q C Z and their 64-bit numbers at two trusted addresses, appended through PlutoVG's own path calls in one call, each number narrowed to float; kinds, count and the 2^24-element bound checked before the path changes. The full sweep is for shared checks only; any other change sweeps each changed function with `--one`. Pest 81 passed on NTS and ZTS; `--one` clean for all five variants.
- 2026-11-15: addition `plutovg_path_stroke_outline()`: PlutoVG's internal FreeType-derived stroker (plutovg-ft-stroker.c) run on a path and exported as a new path. Filled, it matches `plutovg_canvas_stroke_path()` pixel for pixel (40 random paths in StrokeOutlineTest). Pest 69 passed on NTS and ZTS; sweep clean.
- 2026-11-15: `plutovg_surface_get_data()` now returns the address by default; `$copy: true` returns the string copy (not copying is the default).
- 2026-11-15: `plutovg_surface_get_data()` takes `bool $copy = true`; false returns the pixel address C returns, copying nothing. The `plutovg_surface_get_data_address()` addition is removed (it did the same). Pest 57 passed on NTS and ZTS.
- 2026-11-13: added plutovg_surface_blend_colour / _ramp and PLUTOVG_MEMORY_* for venusian-pluto's painting brush; BlendTest checks them against VelvetGE's formula.
- 2026-11-13: ext-plutovg built: all 212 functions + 2 additions; Pest green on php84 NTS + ZTS.

* **2026-11-14**: `plutovg_convert_argb_to_rgba` / `_rgba_to_argb` take `string|int` sources; a `$dst` holding a trusted address is written in place in C, so a conversion between two C buffers makes no PHP string.
* **2026-11-14**: addition `plutovg_surface_put_alpha()`, the inverse of get_alpha: an A8 mask into a surface as 0xCC000000 words, in C.
