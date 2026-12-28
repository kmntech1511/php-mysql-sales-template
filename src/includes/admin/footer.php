<footer class="admin-footer">
    <p class="mb-0">CellPT <span aria-hidden="true">&middot;</span> Khu vực quản trị</p>
</footer>
</div>

<div class="modal fade" id="admin-confirm-modal" tabindex="-1" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-message" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="admin-confirm-title">Xác nhận thao tác</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body" id="admin-confirm-message"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Quay lại</button>
                <button type="button" class="btn btn-primary" id="admin-confirm-submit">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<script>
    const productPriceInput = document.querySelector('[data-product-price]');

    if (productPriceInput) {
        const invalidPriceMessage = 'Nhập giá hợp lệ, tối đa 10 chữ số và 2 chữ số thập phân.';
        const groupedPrice = /^(?:(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]{0,2})?|\.[0-9]{1,2})$/;

        function formatPriceInput(event) {
            const input = productPriceInput;
            const text = input.value;
            const rawPrice = text.replaceAll(',', '');
            const checkGrouping = !event || event.inputType === 'insertFromPaste';

            if (text === '') {
                input.setCustomValidity('');
                return;
            }

            if (!/^[0-9]*(?:\.[0-9]{0,2})?$/.test(rawPrice)
                || (checkGrouping && !groupedPrice.test(text))) {
                input.setCustomValidity(invalidPriceMessage);
                return;
            }

            const [digits, fraction] = rawPrice.split('.');
            const integer = digits.replace(/^0+(?=[0-9])/, '');
            const formattedInteger = integer.replace(/\B(?=([0-9]{3})+(?![0-9]))/g, ',');
            const formattedPrice = fraction === undefined ? formattedInteger : formattedInteger + '.' + fraction;

            input.setCustomValidity(integer.length > 10 || rawPrice === '.' ? invalidPriceMessage : '');
            if (formattedPrice === text) {
                return;
            }

            // Giữ con trỏ sát chữ số đang sửa khi dấu phẩy được thêm hoặc bỏ.
            const removedLeadingZeros = digits.length - integer.length;
            let charactersBeforeCursor = text.slice(0, input.selectionStart).replaceAll(',', '').length;
            charactersBeforeCursor = Math.max(0, charactersBeforeCursor - removedLeadingZeros);
            let cursor = 0;
            while (cursor < formattedPrice.length && charactersBeforeCursor > 0) {
                if (formattedPrice[cursor] !== ',') {
                    charactersBeforeCursor--;
                }
                cursor++;
            }

            input.value = formattedPrice;
            if (document.activeElement === input) {
                input.setSelectionRange(cursor, cursor);
            }
        }

        productPriceInput.addEventListener('input', formatPriceInput);
        formatPriceInput();
    }
</script>
<script>
    (() => {
        const main = document.getElementById('admin-main');
        const modalElement = document.getElementById('admin-confirm-modal');
        const modal = window.bootstrap?.Modal ? new bootstrap.Modal(modalElement) : null;
        let pendingSubmission = null;
        const approvedForms = new WeakSet();

        function fieldMessage(input) {
            if (input.validity.valid) return '';
            if (input.validity.customError) return input.validationMessage;
            if (input.validity.valueMissing) return 'Vui lòng điền thông tin này.';
            if (input.validity.typeMismatch) return 'Vui lòng nhập đúng định dạng.';
            if (input.validity.rangeUnderflow) return 'Giá trị tối thiểu là ' + input.min + '.';
            if (input.validity.rangeOverflow) return 'Giá trị tối đa là ' + input.max + '.';
            if (input.validity.stepMismatch) return 'Vui lòng nhập đúng bước giá trị cho phép.';
            if (input.validity.tooLong) return 'Thông tin vượt quá số ký tự cho phép.';
            return 'Vui lòng kiểm tra lại thông tin.';
        }

        function showFieldError(input) {
            const message = fieldMessage(input);
            const feedback = document.getElementById(input.dataset.feedback);
            input.classList.toggle('is-invalid', message !== '');
            input.setAttribute('aria-invalid', String(message !== ''));
            feedback.textContent = message;
            feedback.hidden = message === '';
            return message === '';
        }

        main?.querySelectorAll('form[method="post"]').forEach(form => {
            const fields = [...form.querySelectorAll('input, select, textarea')].filter(input => input.willValidate);
            fields.forEach((input, index) => {
                input.id ||= 'admin-field-' + [...main.querySelectorAll('form')].indexOf(form) + '-' + index;
                const label = input.closest('div')?.querySelector('label');
                if (label && !label.htmlFor) label.htmlFor = input.id;
                const feedback = document.createElement('p');
                feedback.id = input.id + '-feedback';
                feedback.className = 'invalid-feedback';
                feedback.hidden = true;
                feedback.setAttribute('aria-live', 'polite');
                input.dataset.feedback = feedback.id;
                input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), feedback.id].filter(Boolean).join(' '));
                input.after(feedback);
                input.addEventListener('input', () => {
                    if (input.getAttribute('aria-invalid') === 'true') showFieldError(input);
                });
                input.addEventListener('change', () => {
                    if (input.getAttribute('aria-invalid') === 'true') showFieldError(input);
                });
            });
            form.noValidate = true;
            form.addEventListener('submit', event => {
                if (approvedForms.has(form)) {
                    approvedForms.delete(form);
                    return;
                }
                let firstInvalid = null;
                if (!event.submitter?.formNoValidate) {
                    fields.forEach(input => {
                        if (!showFieldError(input) && firstInvalid === null) firstInvalid = input;
                    });
                }
                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                    return;
                }
                let message = event.submitter?.dataset.confirm || form.dataset.confirm;
                if (form.querySelector('[name="status"]')?.value === 'Cancelled') {
                    message = 'Hủy đơn hàng này? Số lượng sản phẩm trong đơn sẽ được hoàn lại vào tồn kho.';
                }
                if (!message) return;
                if (!modal) {
                    if (!window.confirm(message)) event.preventDefault();
                    return;
                }
                event.preventDefault();
                pendingSubmission = { form, submitter: event.submitter, trigger: document.activeElement };
                document.getElementById('admin-confirm-message').textContent = message;
                modal.show();
            });
        });

        document.getElementById('admin-confirm-submit')?.addEventListener('click', () => {
            if (!pendingSubmission) return;
            const { form, submitter } = pendingSubmission;
            pendingSubmission = null;
            modal.hide();
            approvedForms.add(form);
            form.requestSubmit(submitter || undefined);
        });
        modalElement?.addEventListener('shown.bs.modal', () => {
            modalElement.querySelector('[data-bs-dismiss="modal"]').focus();
        });
        modalElement?.addEventListener('hidden.bs.modal', () => {
            pendingSubmission?.trigger?.focus();
            pendingSubmission = null;
        });

        main?.querySelectorAll('a.btn, button.btn').forEach(button => {
            const label = button.getAttribute('aria-label') || button.textContent.trim();
            if (label && !button.title) button.title = label;
        });
        main?.querySelectorAll('.alert').forEach(alert => {
            alert.setAttribute('role', alert.classList.contains('alert-danger') ? 'alert' : 'status');
        });
        main?.querySelectorAll('.table-responsive').forEach(region => {
            region.setAttribute('aria-label', 'Bảng dữ liệu, có thể cuộn ngang trên màn hình nhỏ');
        });

        const search = main?.querySelector('[data-table-search]');
        if (search) {
            const rows = [...main.querySelectorAll('[data-search-row]')];
            const normalize = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
            const contents = rows.map(row => normalize(row.textContent));
            search.addEventListener('input', () => {
                const keyword = normalize(search.value.trim());
                let count = 0;
                rows.forEach((row, index) => {
                    row.hidden = !contents[index].includes(keyword);
                    if (!row.hidden) count++;
                });
                const initialEmpty = main.querySelector('[data-initial-empty]');
                if (initialEmpty) initialEmpty.hidden = keyword !== '';
                main.querySelector('[data-search-empty]').hidden = count > 0 || (!keyword && initialEmpty !== null);
                main.querySelector('[data-search-result]').textContent = count + ' kết quả';
            });
        }
    })();
</script>
</body>
</html>
