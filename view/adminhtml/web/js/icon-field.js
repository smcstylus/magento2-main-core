/**
 * Copyright (c) 2026 Mihai-Călin SIMION, MIT, see the LICENSE file.
 * SMCstylus_MainCore - icon picker field (templates/icon/field.phtml). Switches between a library icon, a custom
 * SVG and an image, keeps a live preview, and draws a PNG of the icon ("Generate PNG") into the image file input
 * so it travels with the form submit. iconField.rasterize / iconField.applyColor are reusable on their own.
 */
define(['jquery', 'SMCstylus_MainCore/js/form-widgets'], function ($, widgets) {
    'use strict';

    var MAX_SVG = 65536;

    function rootTag(svg) {
        return (String(svg).match(/<svg\b[^>]*>/i) || [''])[0];
    }

    /** Paints an SVG: currentColor becomes the color; without currentColor the root gets the fill. */
    function applyColor(svg, color) {
        svg = String(svg || '');
        if (/currentColor/i.test(svg)) {
            return svg.replace(/currentColor/gi, color);
        }
        var tag = rootTag(svg),
            next = /\sfill\s*=\s*("[^"]*"|'[^']*')/i.test(tag) ?
                tag.replace(/(\sfill\s*=\s*)("[^"]*"|'[^']*')/i, '$1"' + color + '"') :
                tag.replace(/^<svg\b/i, '<svg fill="' + color + '"');

        return tag ? svg.replace(tag, function () {
            return next;
        }) : svg;
    }

    /** viewBox size of the SVG, else its width / height, else 24 x 24. */
    function sizeOf(svg) {
        var tag = rootTag(svg),
            vb = tag.match(/viewBox\s*=\s*["']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i),
            w = tag.match(/\swidth\s*=\s*["']([\d.]+)/i),
            h = tag.match(/\sheight\s*=\s*["']([\d.]+)/i),
            size = vb ? [+vb[1], +vb[2]] : (w && h ? [+w[1], +h[1]] : [24, 24]);

        return size[0] > 0 && size[1] > 0 ? size : [24, 24];
    }

    /**
     * Draws the SVG (its color already applied) on a transparent size x size canvas, aspect ratio kept from the
     * viewBox, centred. Resolves with a PNG Blob.
     */
    function rasterize(svg, size) {
        size = size || 128;

        return new Promise(function (resolve, reject) {
            var dim = sizeOf(svg),
                scale = Math.min(size / dim[0], size / dim[1]),
                w = dim[0] * scale,
                h = dim[1] * scale,
                tag = rootTag(svg),
                // explicit pixel size: an SVG that only has a viewBox cannot be drawn otherwise
                sized = svg.replace(tag, function () {
                    // without a viewBox the old width / height become one, or the drawing would not scale
                    var box = /\sviewBox\s*=/i.test(tag) ? '' : ' viewBox="0 0 ' + dim[0] + ' ' + dim[1] + '"';

                    return tag.replace(/\s(width|height)\s*=\s*("[^"]*"|'[^']*')/gi, '')
                        .replace(/^<svg\b/i, '<svg width="' + w + '" height="' + h + '"' + box);
                }),
                img = new Image();

            img.onload = function () {
                try {
                    var canvas = document.createElement('canvas');

                    canvas.width = canvas.height = size;
                    canvas.getContext('2d').drawImage(img, (size - w) / 2, (size - h) / 2, w, h);
                    canvas.toBlob(function (blob) {
                        blob ? resolve(blob) : reject(new Error('toBlob'));
                    }, 'image/png');
                } catch (e) {
                    reject(e);
                }
            };
            img.onerror = function () {
                reject(new Error('image'));
            };
            img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(sized);
        });
    }

    function iconField(config, element) {
        var $root = $(element),
            L = config.labels || {},
            $kinds = $root.find('[data-if-kind]'),
            $remix = $root.find('[data-if-remix]'),
            $name = $root.find('[data-if-name]'),
            $color = $root.find('[data-if-color]'),
            $svg = $root.find('[data-if-svg]'),
            $svgFile = $root.find('[data-if-svgfile]'),
            $image = $root.find('[data-if-image]'),
            $generated = $root.find('[data-if-generated]'),
            $use = $root.find('[data-if-useimage]'),
            $preview = $root.find('[data-if-preview]'),
            $error = $root.find('[data-if-error]'),
            $gen = $root.find('[data-if-generate]'),
            remixSvg = config.remixSvg || '',
            objectUrl = null;

        (config.fontLibraries || []).forEach(function (lib) {
            var has = lib.css && $('link[rel="stylesheet"]').filter(function () {
                return $(this).attr('href') === lib.css;
            }).length;

            if (lib.css && !has) {
                $('<link rel="stylesheet" type="text/css"/>').attr('href', lib.css).appendTo('head');
            }
        });

        function kind() {
            return $kinds.filter(':checked').val() || 'icon';
        }

        function fail(text) {
            $error.text(text || '').prop('hidden', !text);
        }

        function img(src) {
            return $('<img alt=""/>').attr('src', src);
        }

        function paint() {
            var k = kind(), name = $remix.val();

            $name.text(name);
            $preview.empty().css('color', $color.val());
            if (k === 'icon') {
                name && $preview.append($('<i/>').addClass('ri-' + name.replace(/^ri-/, '')));
            } else if (k === 'svg') {
                // an <img> never runs scripts, whatever the file holds
                $svg.val() && $preview.append(img('data:image/svg+xml;charset=utf-8,' +
                    encodeURIComponent(applyColor($svg.val(), $color.val()))));
            } else if (objectUrl || config.imageUrl) {
                $preview.append(img(objectUrl || config.imageUrl));
            }
        }

        function show() {
            var k = kind();

            $root.find('[data-if-when]').each(function () {
                $(this).prop('hidden', ($(this).data('ifWhen') + '').split(' ').indexOf(k) < 0);
            });
            $use.val(k === 'image' ? 1 : 0);
            fail('');
            paint();
        }

        function setObjectUrl(blob) {
            objectUrl && URL.revokeObjectURL(objectUrl);
            objectUrl = blob ? URL.createObjectURL(blob) : null;
        }

        // A generated PNG shows the icon / color / SVG it was drawn from: once one of them changes it is stale,
        // so the file input is emptied and the preview falls back to the stored image.
        function dropGenerated() {
            if (+$generated.val() !== 1) {
                return;
            }
            $generated.val(0);
            $image.val('');
            setObjectUrl(null);
        }

        // The browser hands over the class ("ri-file-pdf-2-fill"); the field keeps the name only, and fetches
        // its SVG so Generate PNG can draw it.
        var open = widgets.iconBrowser(config, function (full) {
            var name = String(full).split(/\s+/).pop().replace(/^ri-/, '');

            $remix.val(name);
            remixSvg = '';
            dropGenerated();
            paint();
            $.getJSON(config.svgUrl, {name: name}).done(function (data) {
                $remix.val() === name && (remixSvg = data && data.svg || '');
            });
        });

        function currentSvg() {
            if (kind() === 'svg') {
                return $.Deferred().resolve($svg.val()).promise();
            }
            if (remixSvg) {
                return $.Deferred().resolve(remixSvg).promise();
            }

            return $.getJSON(config.svgUrl, {name: $remix.val()}).then(function (data) {
                return data && data.svg ? (remixSvg = data.svg) : $.Deferred().reject().promise();
            });
        }

        $root.find('[data-if-pick]').on('click', function () {
            open && open();
        });
        $kinds.on('change', show);
        $color.on('input change', function () {
            dropGenerated();
            paint();
        });

        $svgFile.on('change', function () {
            var file = this.files && this.files[0], reader;

            fail('');
            if (!file) {
                return;
            }
            if (file.size > MAX_SVG) {
                $svgFile.val('');
                return fail(L.svgTooBig);
            }
            reader = new FileReader();
            reader.onload = function () {
                $svg.val(String(reader.result));
                dropGenerated();
                paint();
            };
            reader.onerror = function () {
                fail(L.svgUnreadable);
            };
            reader.readAsText(file);
        });

        // a file chosen by hand is not a generated one
        $image.on('change', function () {
            $generated.val(0);
            setObjectUrl(this.files && this.files[0]);
            paint();
        });

        $gen.on('click', function () {
            var $label = $gen.find('span');

            if ($gen.prop('disabled')) {
                return;
            }
            fail('');
            $gen.prop('disabled', true);
            $label.text(L.generating);
            Promise.resolve(currentSvg()).then(function (svg) {
                return rasterize(applyColor(svg, $color.val()), 128);
            }, function () {
                throw new Error('svg');
            }).then(function (blob) {
                var data = new DataTransfer();

                data.items.add(new File([blob], 'icon.png', {type: 'image/png'}));
                $image[0].files = data.files;
                $generated.val(1);
                setObjectUrl(blob);
                $kinds.filter('[value="image"]').prop('checked', true);
                show();
            }).catch(function (e) {
                fail(e && e.message === 'svg' ? L.iconUnavailable : L.pngFailed);
            }).then(function () {
                $gen.prop('disabled', false);
                $label.text(L.generate);
            });
        });

        show();
    }

    iconField.rasterize = rasterize;
    iconField.applyColor = applyColor;

    return iconField;
});
