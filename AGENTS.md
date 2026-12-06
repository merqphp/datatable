# Code style

These rules apply throughout the repository, including the package, playground, and tests.

## PHP classes and interfaces

- Use four spaces for indentation, following `.editorconfig`.
- Keep constants and properties together at the top of the class. If the class declares a constructor, place it immediately after the properties and before every other method, including static factories.
- In PHP classes and interfaces outside migrations, document methods with multiline PHPDoc, including constructors, interface methods, abstract methods, and their implementations. Describe the method's purpose and follow the wording of nearby methods.

## JavaScript and TypeScript

- Use two spaces for indentation, never tabs, in all JavaScript, TypeScript, JSX, TSX, and Vue files, including configuration files and examples.
- Omit optional statement-ending semicolons.
- Use single quotes for JavaScript and TypeScript string literals.
- Keep formatting consistent with the Vite Plus formatter configuration in `vite.config.ts` and with `.editorconfig`.

## Documentation comments

- Keep database migrations free of documentation comments, including on the migration class and its `up()` and `down()` methods.
- Add comments where they clarify a contract, purpose, or behavior. A file does not need a documentation block simply because it exists. Follow the short, descriptive style of the original UI package.
- Write PHPDoc and JSDoc descriptions in English.
- Always write PHPDoc and JSDoc blocks across multiple lines. Put the opening `/**` and closing `*/` on separate lines, even for a single sentence or a single annotation.
- Use "define" instead of "declare" when describing definitions.

## Vue components

- Place `<template>` before `<script>` or `<script setup>` in both component files and documentation examples.
- Place any optional `<style>` block after the script block.

## Component styling

- Keep package components headless and free of visual styles. The consumer owns their appearance, including how cell values such as text are rendered.
- Style playground consumer components with Tailwind utilities. Avoid custom CSS and Vue `<style>` blocks when the styling can be expressed with Tailwind.
