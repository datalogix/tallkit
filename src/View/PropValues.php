<?php

namespace TALLKit\View;

// The values each component's variant, size and color props know, for the warning app.debug logs on an unknown one.
// tests/Unit/View/PropValuesTest.php keeps the lists of components in step with their @props.
class PropValues
{
    public const SIZES = ['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl', 'none', 'full'];

    public const FRAME_VARIANTS = ['subtle', 'strong', 'inverse', 'accent', 'ghost', 'none'];

    public const BUTTON_VARIANTS = [
        'outline', 'filled', 'soft', 'ghost', 'subtle', 'primary', 'accent', 'inverse', 'info', 'success', 'danger',
        'warning', 'none',
    ];

    public const UPLOAD_VARIANTS = ['dropzone', 'button', 'list', 'gallery', 'avatar', 'logo', 'inline', 'document'];

    // A frame's variant may also be a color name (an alias of color).
    public const COLOR_VARIANTS = ['aside', 'footer', 'header', 'sidebar'];

    public const VARIANTS = [
        'alert' => ['soft', 'outline', 'subtle', 'solid'],
        'aside' => self::FRAME_VARIANTS,
        'avatar' => ['subtle', 'outline', 'ghost'],
        'badge' => ['soft', 'solid', 'outline', 'subtle'],
        'button' => self::BUTTON_VARIANTS,
        'card' => ['outline', 'soft', 'ghost'],
        'carousel.indicators' => ['counter'],
        'checkbox.group' => ['cards', 'segmented'],
        'comment' => ['bubble', 'card', 'ghost'],
        'comment.group' => ['bubble', 'card', 'ghost'],
        'fab' => self::BUTTON_VARIANTS,
        'footer' => self::FRAME_VARIANTS,
        'header' => self::FRAME_VARIANTS,
        'heading' => ['strong', 'subtle', 'accent', 'none'],
        'heatmap' => ['weeks'],
        'kbd' => ['text'],
        'loading' => ['dots', 'bar', 'ring', 'ball', 'infinity'],
        'menu.item' => ['danger'],
        'modal' => ['flyout', 'floating', 'bare'],
        'modal.confirm' => ['danger', 'delete'],
        'nav' => ['accent'],
        'nav.indicator' => ['accent'],
        'nav.item' => ['accent'],
        'notification' => ['inline'],
        'progress' => ['accent'],
        'radio.group' => ['cards', 'segmented'],
        'sidebar' => self::FRAME_VARIANTS,
        'status' => ['soft', 'card', 'outline', 'ghost', 'solid'],
        'status.group' => ['soft', 'card', 'outline', 'ghost', 'solid'],
        'tab' => ['line', 'pills', 'segmented'],
        'tab.group' => ['line', 'pills', 'segmented'],
        'tab.tabs' => ['line', 'pills', 'segmented'],
        'text' => ['strong', 'subtle', 'accent', 'none'],
        'timeline' => ['card'],
        'timeline.item' => ['card'],
        'toggle' => ['filled', 'ghost', 'subtle'],
        'upload' => self::UPLOAD_VARIANTS,
        'upload.dropzone' => self::UPLOAD_VARIANTS,
        'upload.tile' => self::UPLOAD_VARIANTS,
    ];

    public const SIZED = [
        'accordion', 'accordion.content', 'accordion.heading', 'accordion.item', 'address.fields',
        'address.form', 'alert', 'alert.close', 'avatar', 'avatar.group', 'avatar.menu', 'avatar.profile',
        'badge', 'badge.close', 'badge.group', 'brand', 'breadcrumb', 'breadcrumb.item', 'button',
        'button.group', 'button.menu', 'calendar', 'card', 'checkbox.group', 'color-picker.button',
        'combobox.option', 'command', 'command.modal', 'comment', 'comment.group', 'confirm', 'container',
        'content', 'credit-card.fields', 'credit-card.form', 'data-list', 'data-list.item', 'datetime-picker',
        'empty', 'error', 'fab', 'field.control', 'field.group', 'field.group.prefix', 'field.group.side',
        'field.group.suffix', 'fieldset', 'file', 'file.group', 'file.preview', 'flag', 'form.card',
        'form.section', 'heading', 'heatmap', 'icon', 'image', 'input.stepper', 'item', 'item.group', 'kanban',
        'kanban.card', 'kanban.column', 'kbd', 'label', 'list', 'listbox', 'listbox.item', 'listbox.items',
        'loading', 'menu', 'menu.choice', 'menu.choice-group', 'menu.group', 'menu.heading', 'menu.item',
        'menu.submenu', 'modal', 'modal.confirm', 'nav', 'nav.group', 'nav.item', 'nav.menu', 'notification',
        'notification.item', 'notification.list', 'notification.panel', 'otp.input', 'otp.separator',
        'page.error', 'page.header', 'pagination', 'pagination.jump', 'phone', 'popover', 'progress',
        'property', 'radio.group', 'range', 'rating', 'section', 'similar', 'skeleton.box', 'skeleton.circle',
        'skeleton.group', 'skeleton.line', 'slider.tick', 'sparkline', 'status', 'status.group', 'stepper',
        'stepper.line', 'stepper.step', 'switcher', 'tab', 'tab.group', 'tab.tabs', 'text', 'timeline',
        'timeline.item', 'toc', 'tree.item', 'upload.chip', 'upload.dropzone', 'upload.hint',
        'upload.list-item', 'upload.modal', 'upload.preview', 'upload.tile', 'upload.type-icon',
    ];

    public const COLORED = [
        'alert', 'aside', 'avatar', 'badge', 'badge.group', 'button', 'calendar', 'card', 'carousel',
        'carousel.controls', 'carousel.indicators', 'carousel.thumbnails', 'comment', 'footer', 'header',
        'heading', 'heatmap', 'listbox', 'listbox.items', 'nav', 'nav.indicator', 'nav.item', 'otp.input',
        'progress', 'property', 'rating', 'sidebar', 'sparkline', 'status', 'stepper', 'stepper.step', 'tab',
        'tab.group', 'tab.tabs', 'text', 'timeline.item', 'upload.chip', 'upload.dropzone', 'upload.list-item',
        'upload.tile',
    ];

    // Values a color prop takes besides the palette, accent and inverse.
    public const COLOR_EXTRAS = [
        'avatar' => ['auto', 'filled', 'outline', 'ghost', 'subtle'],
    ];
}
