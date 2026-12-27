<script>
    (() => {
        if (window.__laudiPanelHistoryReady) {
            return;
        }

        window.__laudiPanelHistoryReady = true;

        const modalId = 'database-notifications';
        let hasHistoryEntry = false;
        let skipNextPop = false;

        const isModalState = (state) =>
            Boolean(
                state &&
                    typeof state === 'object' &&
                    state.laudiPanelModal === modalId,
            );

        const isModalOpen = () =>
            document.querySelector(
                '.fi-modal.fi-modal-open[data-fi-modal-id="' +
                    modalId +
                    '"], #' +
                    modalId +
                    '.fi-modal-open',
            ) !== null;

        window.addEventListener('x-modal-opened', (event) => {
            if (event.detail?.id !== modalId) {
                return;
            }

            if (isModalState(window.history.state)) {
                hasHistoryEntry = true;

                return;
            }

            window.history.pushState(
                { ...window.history.state, laudiPanelModal: modalId },
                '',
                window.location.href,
            );
            hasHistoryEntry = true;
        });

        window.addEventListener('modal-closed', (event) => {
            if (event.detail?.id !== modalId || !hasHistoryEntry) {
                return;
            }

            hasHistoryEntry = false;

            if (isModalState(window.history.state)) {
                skipNextPop = true;
                window.history.back();
                window.setTimeout(() => {
                    skipNextPop = false;
                }, 300);
            }
        });

        window.addEventListener('popstate', () => {
            if (skipNextPop) {
                skipNextPop = false;

                return;
            }

            if (isModalState(window.history.state)) {
                return;
            }

            hasHistoryEntry = false;

            if (isModalOpen()) {
                window.dispatchEvent(
                    new CustomEvent('close-modal', {
                        detail: { id: modalId },
                    }),
                );
            }
        });
    })();
</script>
