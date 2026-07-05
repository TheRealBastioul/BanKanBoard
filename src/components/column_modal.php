<div class="modal-overlay" id="column-modal-overlay" onclick="handleColumnOverlayClick(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <button type="button" onclick="requestCloseColumnModal()">&#10005;</button>
            <h3>New column</h3>
            <button type="button" onclick="submitNewColumn()">Save</button>
        </div>

        <label>Column name</label><br>
        <input type="text" id="new-column-name" maxlength="100" style="width:100%;"><br>

        <label>Background color</label><br>
        <input type="color" id="new-column-bg" value="#f0f0f0"><br>

        <label>Border color</label><br>
        <input type="color" id="new-column-border" value="#cccccc"><br>

        <label>Text color</label><br>
        <input type="color" id="new-column-text" value="#000000"><br>
    </div>
</div>

<script>
function handleColumnOverlayClick(evt) {
    if (evt.target.id !== 'column-modal-overlay') return;
    requestCloseColumnModal();
}

function requestCloseColumnModal() {
    const nameEntered = document.getElementById('new-column-name').value.trim() !== '';
    if (nameEntered) {
        if (confirm('Discard this new column?')) {
            document.getElementById('column-modal-overlay').style.display = 'none';
        }
    } else {
        document.getElementById('column-modal-overlay').style.display = 'none';
    }
}

function openColumnModal() {
    document.getElementById('new-column-name').value = '';
    document.getElementById('new-column-bg').value = '#f0f0f0';
    document.getElementById('new-column-border').value = '#cccccc';
    document.getElementById('new-column-text').value = '#000000';
    document.getElementById('column-modal-overlay').style.display = 'flex';
}

function submitNewColumn() {
    const name = document.getElementById('new-column-name').value;
    if (!name) { alert('Enter a column name.'); return; }

    const bg = document.getElementById('new-column-bg').value;
    const border = document.getElementById('new-column-border').value;
    const text = document.getElementById('new-column-text').value;

    postAction('column_actions.php', { action: 'add_column', name: name }).then(res => {
        if (!res.success) { alert(res.error); return; }
        postAction('theme_actions.php', {
            action: 'save_column_theme',
            column_id: res.column_id,
            background_color: bg,
            border_color: border,
            text_color: text
        }).then(() => location.reload());
    });
}
</script>