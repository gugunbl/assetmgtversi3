(function () {
    'use strict';

    var overlay = document.getElementById('global-loading-overlay');
    if (!overlay) {
        return;
    }

    var navigationPending = false;
    var formSubmissionsPending = 0;
    var ajaxPending = false;
    var livewireActionsPending = 0;
    var submittedForms = new WeakSet();
    var submitEventsInProgress = new WeakSet();

    function isBusy() {
        return navigationPending
            || formSubmissionsPending > 0
            || ajaxPending
            || livewireActionsPending > 0;
    }

    function renderOverlay() {
        var visible = isBusy();
        overlay.hidden = !visible;
        overlay.setAttribute('aria-hidden', visible ? 'false' : 'true');
        document.body.classList.toggle('global-loading-active', visible);
    }

    function isNavigationLink(event, link) {
        if (!link || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || link.hasAttribute('download')
            || link.hasAttribute('data-loading-ignore')
            || link.closest('#global-loading-overlay')
            || link.hasAttribute('data-toggle')
            || link.hasAttribute('data-bs-toggle')) {
            return false;
        }

        var target = link.getAttribute('target');
        if (target && target.toLowerCase() !== '_self') {
            return false;
        }

        var url;
        try {
            url = new URL(link.href, window.location.href);
        } catch (error) {
            return false;
        }

        if (url.origin !== window.location.origin
            || (url.protocol !== 'http:' && url.protocol !== 'https:')
            || (url.pathname === window.location.pathname
                && url.search === window.location.search
                && url.hash !== '')) {
            return false;
        }

        return true;
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        var link = target && target.closest ? target.closest('a[href]') : null;

        if (!isNavigationLink(event, link)) {
            return;
        }

        if (isBusy()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        navigationPending = true;
        renderOverlay();
        window.setTimeout(function () {
            if (event.defaultPrevented && navigationPending) {
                navigationPending = false;
                renderOverlay();
            }
        }, 0);
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)
            || event.defaultPrevented
            || form.hasAttribute('data-loading-ignore')
            || (form.target && form.target.toLowerCase() !== '_self')) {
            return;
        }

        if (isBusy() || submittedForms.has(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        submittedForms.add(form);
        submitEventsInProgress.add(form);
        formSubmissionsPending += 1;
        renderOverlay();

        window.setTimeout(function () {
            submitEventsInProgress.delete(form);
            if (event.defaultPrevented && submittedForms.has(form)) {
                submittedForms.delete(form);
                formSubmissionsPending = Math.max(0, formSubmissionsPending - 1);
                renderOverlay();
            }
        }, 0);
    });

    var nativeFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        if (this.hasAttribute('data-loading-ignore')
            || (this.target && this.target.toLowerCase() !== '_self')) {
            return nativeFormSubmit.apply(this, arguments);
        }

        if (submitEventsInProgress.has(this)) {
            submitEventsInProgress.delete(this);
            return nativeFormSubmit.apply(this, arguments);
        }

        if (isBusy() || submittedForms.has(this)) {
            return;
        }

        submittedForms.add(this);
        formSubmissionsPending += 1;
        renderOverlay();
        return nativeFormSubmit.apply(this, arguments);
    };

    if (window.jQuery) {
        window.jQuery(document)
            .on('ajaxStart.globalLoading', function () {
                ajaxPending = true;
                renderOverlay();
            })
            .on('ajaxStop.globalLoading', function () {
                ajaxPending = false;
                renderOverlay();
            });
    }

    function installLivewireHook() {
        if (!window.Livewire || typeof window.Livewire.hook !== 'function') {
            return false;
        }

        window.Livewire.hook('commit', function (payload) {
            var calls = payload.commit && Array.isArray(payload.commit.calls)
                ? payload.commit.calls
                : [];
            var hasUserAction = calls.some(function (call) {
                return !(call.metadata && call.metadata.type === 'poll');
            });

            if (!hasUserAction) {
                return;
            }

            livewireActionsPending += 1;
            renderOverlay();

            var finished = false;
            function finishAction() {
                if (finished) {
                    return;
                }

                finished = true;
                livewireActionsPending = Math.max(0, livewireActionsPending - 1);
                renderOverlay();
            }

            payload.succeed(finishAction);
            payload.fail(finishAction);
        });

        return true;
    }

    if (!installLivewireHook()) {
        document.addEventListener('livewire:init', installLivewireHook, { once: true });
    }

    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) {
            return;
        }

        navigationPending = false;
        formSubmissionsPending = 0;
        ajaxPending = false;
        livewireActionsPending = 0;
        submittedForms = new WeakSet();
        renderOverlay();
    });
})();
