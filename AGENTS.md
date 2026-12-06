# Code style

These rules apply throughout the repository, including the package, playground, and tests.

## PHP classes and interfaces

- Use four spaces for indentation, following `.editorconfig`.
- Keep constants and properties together at the top of the class. If the class declares a constructor, place it immediately after the properties and before every other method, including static factories.

## JavaScript and TypeScript

- Use two spaces for indentation, never tabs, in all JavaScript, TypeScript, JSX, TSX, and Vue files, including configuration files and examples.
- Omit optional statement-ending semicolons.
- Use single quotes for JavaScript and TypeScript string literals.
- Keep formatting consistent with the Vite Plus formatter configuration in `vite.config.ts` and with `.editorconfig`.

## Documentation comments

- Keep database migrations free of documentation comments, including on the migration class and its `up()` and `down()` methods.
- Give every PHP class and trait property its own multiline PHPDoc block, including static properties and properties promoted in constructors. Place it directly above the property declaration. This requirement applies to properties only, including in the playground and tests.
- Focus other documentation on the public PHP API. Document contracts a caller needs to know, such as callback inputs, defaults, side effects, and types that a signature cannot express.
- Elsewhere, add a comment only when it explains a non-obvious constraint or the reason for a decision. Omit comments that restate a name, describe visible markup or styling, or repeat the same contract on an implementation.
- Write PHPDoc and JSDoc descriptions in English.
- Always write PHPDoc and JSDoc blocks across multiple lines. Put the opening `/**` and closing `*/` on separate lines, even for a single sentence or a single annotation.
- Use "define" instead of "declare" when describing definitions.

## Vue components

- Place `<template>` before `<script>` or `<script setup>` in both component files and documentation examples.
- Place any optional `<style>` block after the script block.

## Component styling

- Keep package components headless and free of visual styles. The consumer owns their appearance, including how cell values such as text are rendered.
- Style playground consumer components with Tailwind utilities. Avoid custom CSS and Vue `<style>` blocks when the styling can be expressed with Tailwind.

## Data table scope

- Until the user reopens them, exclude enum and model filters, built-in column types, column appearance settings, visual variants, installation of the example table, and Scout cursor pagination from implementation work and future feature-gap reports.
