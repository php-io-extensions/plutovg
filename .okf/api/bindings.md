---
type: API
title: Bindings
description: What ext-plutovg binds, under which names, and the binding additions.
resource: docs/superpowers/specs/2026-11-13-plutovg-design.md
tags: [plutovg, api]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-02T17:46:24Z }
---

# Bindings

- All 212 `PLUTOVG_API` functions of `lib/plutovg/include/plutovg.h`, C names, C parameter order.
- Value structs: `plutovg_point`, `plutovg_rect`, `plutovg_matrix`, `plutovg_color`, `plutovg_gradient_stop`, `plutovg_path_element(_header)`.
- Handles (one reference each): `plutovg_surface`, `plutovg_canvas`, `plutovg_paint`, `plutovg_path`, `plutovg_font_face`, `plutovg_font_face_cache`. Iterators: `plutovg_path_iterator`, `plutovg_text_iterator`.
- `plutovg_surface_get_data($surface, bool $copy = false): int|string`: the address C returns by default, with nothing copied, or with `$copy` a copy of the pixels (it replaces the earlier `plutovg_surface_get_data_address` addition).
- Additions: `plutovg_surface_get_alpha` (packed alpha plane: a white fill's a8 coverage), `plutovg_surface_create_for_address` (draw into memory another extension owns; owner kept alive), `plutovg_path_append_segments` (segment letters M L Q C Z and their 64-bit numbers at two trusted addresses, appended as the path calls would in one call, each number narrowed to float), `plutovg_buffer_create`, `plutovg_buffer_get_data` and `plutovg_buffer_get_size` (a `plutovg_buffer`: zeroed native bytes outside `memory_limit`, 1 to INT_MAX of them, at an address stable for the object's life, freed when it goes; an Error when the allocation fails).
- Every translation is in the design spec's "Names and translations"; there are no others.
