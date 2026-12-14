<script>
    (function() {
        function scrollToLastItem(tbody) {
            var form = tbody.closest('form');
            var container = form ? form.querySelector('.content-info') : null;
            if (!container) {
                return;
            }

            window.requestAnimationFrame(function() {
                container.scrollTop = container.scrollHeight;
            });
        }

        function bindItemScroll() {
            document.querySelectorAll('#product-rows').forEach(function(tbody) {
                if (tbody.dataset.itemScrollBound) {
                    return;
                }

                tbody.dataset.itemScrollBound = '1';
                new MutationObserver(function(mutations) {
                    if (mutations.some(function(mutation) {
                            return mutation.addedNodes.length > 0;
                        })) {
                        scrollToLastItem(tbody);
                    }
                }).observe(tbody, {
                    childList: true
                });
            });
        }

        document.addEventListener('DOMContentLoaded', bindItemScroll);
        window.addEventListener('load', bindItemScroll);
    })();
</script>
