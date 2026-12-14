<footer class="admin-footer">
    <p class="mb-0">CellPT <span aria-hidden="true">&middot;</span> Khu vực quản trị</p>
</footer>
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
</body>
</html>
