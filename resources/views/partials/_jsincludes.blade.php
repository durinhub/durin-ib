<script src="/js/pagescript.js"></script>


@if(Auth::check() && Auth::user()->canDo(App\Enums\AdminRightsEnum::CreateBlacklistedStrings))
    <style>
        #context-menu {
            display: none;
            position: fixed;
            z-index: 1000;
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 5px;
            box-shadow: 0 2px 8px #0003;
        }

        #context-menu button {
            display: block;
            width: 100%;
            border: none;
            background: white;
            padding: 10px 15px;
            cursor: pointer;
            text-align: left;
            white-space: nowrap;
        }

        #context-menu button:hover {
            background: #eee;
        }

        #modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: #0008;
            align-items: center;
            justify-content: center;
        }

        #modal.open {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 24px;
            border-radius: 8px;
            width: min(400px, 90vw);
        }

        .modal-content input {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            margin: 12px 0;
        }
    </style>

<div id="context-menu">
        <button type="button" id="copy-selection">
            Copiar
        </button>

        <button type="button" id="use-selection">
            Blacklistar String
        </button>
    </div>

    <div id="modal" role="dialog"
         aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-content">
            <h2 id="modal-title">Blacklistar nova string</h2>

            <form action="{{ route('blacklist.store') }}" method="POST">
                @csrf
                <label for="selected-text">Texto selecionado:</label>
                <input
                    type="text"
                    id="selected-text"
                    name="conteudo"
                    required
                >

                <button type="submit" class="form-control btn mini-btn">Submit</button>
                <button type="button" id="close-modal" class="form-control btn mini-btn-revert">
                    Cancel
                </button>
            </form>
        </div>
    </div>


<script>
        const copyButton =
            document.getElementById('copy-selection');

        const contextMenu =
            document.getElementById('context-menu');

        const modal = document.getElementById('modal');

        const textInput =
            document.getElementById('selected-text');

        let selectedText = '';

        let feedbackTimer = null;

        function escondeContextMenu() {
            if (feedbackTimer !== null) {
                clearTimeout(feedbackTimer);
                feedbackTimer = null;
            }

            contextMenu.style.display = 'none';
        }

        document.addEventListener('contextmenu', event => {
            const selection = window.getSelection();
            selectedText = selection
                ? selection.toString().trim()
                : '';

            if (!selectedText) {
                escondeContextMenu();
                return; // Keep the native context menu
            }

            event.preventDefault();

            // Discard the feedback of a previous copy
            if (feedbackTimer !== null) {
                clearTimeout(feedbackTimer);
                feedbackTimer = null;

                if (copyButton.dataset.label)
                    copyButton.textContent = copyButton.dataset.label;
            }

            contextMenu.style.display = 'block';

            // Keep the menu inside the viewport
            contextMenu.style.left =
                Math.max(0, Math.min(
                    event.clientX,
                    window.innerWidth - contextMenu.offsetWidth
                )) + 'px';

            contextMenu.style.top =
                Math.max(0, Math.min(
                    event.clientY,
                    window.innerHeight - contextMenu.offsetHeight
                )) + 'px';
        });

        // Clicking the menu must not clear the text the user selected
        contextMenu.addEventListener('mousedown', event => {
            event.preventDefault();
        });

        function copiaParaClipboard(text) {
            if (navigator.clipboard && window.isSecureContext)
                return navigator.clipboard.writeText(text);

            // Fallback for pages served over plain http, where the
            // asynchronous clipboard API is not available
            return new Promise((resolve, reject) => {
                const helper = document.createElement('textarea');
                helper.value = text;
                helper.setAttribute('readonly', '');
                helper.style.position = 'fixed';
                helper.style.top = '-1000px';
                document.body.appendChild(helper);
                helper.select();

                try {
                    if (document.execCommand('copy'))
                        resolve();
                    else
                        reject(new Error('copy command refused'));
                } catch (error) {
                    reject(error);
                } finally {
                    helper.remove();
                }
            });
        }

        function feedbackBotao(button, message, delay) {
            if (!button.dataset.label)
                button.dataset.label = button.textContent.trim();

            button.textContent = message;

            feedbackTimer = setTimeout(() => {
                feedbackTimer = null;
                button.textContent = button.dataset.label;
                contextMenu.style.display = 'none';
            }, delay);
        }

        copyButton.addEventListener('click', () => {
            if (!selectedText) {
                escondeContextMenu();
                return;
            }

            copiaParaClipboard(selectedText)
                .then(() => feedbackBotao(copyButton, 'Copiado!', 150))
                .catch(() => feedbackBotao(copyButton, 'Falha ao copiar', 250));
        });

        document.getElementById('use-selection')
            .addEventListener('click', () => {
                textInput.value = selectedText;
                escondeContextMenu();
                modal.classList.add('open');
                textInput.focus();
                textInput.select();
            });

        document.getElementById('close-modal')
            .addEventListener('click', () => {
                modal.classList.remove('open');
            });

        document.addEventListener('click', event => {
            if (!contextMenu.contains(event.target)) {
                escondeContextMenu();
            }
        });

        modal.addEventListener('click', event => {
            if (event.target === modal) {
                modal.classList.remove('open');
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                escondeContextMenu();
                modal.classList.remove('open');
            }
        });
</script>

@endif