(function ($) {
    'use strict';

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getMentionQuery(text, cursorPosition) {
        var beforeCursor = text.substring(0, cursorPosition);
        var match = beforeCursor.match(/(^|\s)@([^\s@]*)$/);

        if (!match) {
            return null;
        }

        return {
            start: cursorPosition - match[2].length - 1,
            end: cursorPosition,
            query: match[2].toLowerCase()
        };
    }

    function getSuggestionsBox($input) {
        return $input.closest('.mention-box').find('.mention-suggestions').first();
    }

    function hideSuggestions($input) {
        getSuggestionsBox($input).addClass('d-none').empty();
        $input.data('mentionQuery', null);
    }

    function renderSuggestions($input, users) {
        var $suggestions = getSuggestionsBox($input);

        if (!users.length) {
            $suggestions.addClass('d-none').empty();
            return;
        }

        var html = users.map(function (user, index) {
            var initial = (user.name || user.email || '?').charAt(0).toUpperCase();

            return '<button type="button" class="mention-suggestion-item ' + (index === 0 ? 'active' : '') + '" data-user-id="' + escapeHtml(user.id) + '">' +
                '<span class="mention-avatar">' + escapeHtml(initial) + '</span>' +
                '<span>' +
                    '<strong>' + escapeHtml(user.name) + '</strong>' +
                    '<span class="mention-user-email">' + escapeHtml(user.email) + '</span>' +
                '</span>' +
            '</button>';
        }).join('');

        $suggestions.html(html).removeClass('d-none');
    }

    function updateSuggestions($input) {
        var users = window.pmoMentionUsers || [];
        var input = $input.get(0);
        var query = getMentionQuery(input.value, input.selectionStart);

        $input.data('mentionQuery', query);

        if (!query) {
            hideSuggestions($input);
            return;
        }

        var matches = users.filter(function (user) {
            var name = String(user.name || '').toLowerCase();
            var email = String(user.email || '').toLowerCase();

            return !query.query
                || name.indexOf(query.query) !== -1
                || email.indexOf(query.query) !== -1;
        }).slice(0, 8);

        renderSuggestions($input, matches);
    }

    function insertMention($input, user) {
        var query = $input.data('mentionQuery');
        var input = $input.get(0);
        var mentionText = '@' + user.name + ' ';

        if (!query) {
            return;
        }

        input.value = input.value.substring(0, query.start) + mentionText + input.value.substring(query.end);
        var cursorPosition = query.start + mentionText.length;
        input.focus();
        input.setSelectionRange(cursorPosition, cursorPosition);

        hideSuggestions($input);
    }

    $(document).on('input keyup click', 'textarea.mention-input', function (event) {
        if (['ArrowUp', 'ArrowDown', 'Enter', 'Escape'].indexOf(event.key) !== -1) {
            return;
        }

        updateSuggestions($(this));
    });

    $(document).on('keydown', 'textarea.mention-input', function (event) {
        var $input = $(this);
        var $suggestions = getSuggestionsBox($input);
        var $items = $suggestions.find('.mention-suggestion-item');

        if ($suggestions.hasClass('d-none') || !$items.length) {
            return;
        }

        var currentIndex = $items.index($items.filter('.active'));

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            $items.removeClass('active').eq((currentIndex + 1) % $items.length).addClass('active');
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            $items.removeClass('active').eq((currentIndex - 1 + $items.length) % $items.length).addClass('active');
        } else if (event.key === 'Enter') {
            event.preventDefault();
            var userId = $items.filter('.active').data('user-id');
            var user = (window.pmoMentionUsers || []).find(function (item) {
                return item.id == userId;
            });

            if (user) {
                insertMention($input, user);
            }
        } else if (event.key === 'Escape') {
            hideSuggestions($input);
        }
    });

    $(document).on('mousedown', '.mention-suggestions .mention-suggestion-item', function (event) {
        event.preventDefault();

        var $suggestions = $(this).closest('.mention-suggestions');
        var $input = $suggestions.closest('.mention-box').find('textarea.mention-input').first();
        var userId = $(this).data('user-id');
        var user = (window.pmoMentionUsers || []).find(function (item) {
            return item.id == userId;
        });

        if (user) {
            insertMention($input, user);
        }
    });

    $(document).on('click', function (event) {
        if (!$(event.target).closest('.mention-box').length) {
            $('textarea.mention-input').each(function () {
                hideSuggestions($(this));
            });
        }
    });
})(jQuery);
