<div class="modal-overlay" id="card-modal-overlay" onclick="handleOverlayClick(event, 'card-modal-overlay')">
    <div class="modal-box" onclick="event.stopPropagation()">

        <div id="card-view-screen">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <h3 id="view-title"></h3>
                <div style="display:flex;align-items:center;gap:6px;">
                    <div class="menu-wrap">
                        <button type="button" onclick="toggleMenu(this)">&#8942;</button>
                        <div class="menu-popover">
                            <button type="button" onclick="switchToEdit()">Edit</button>
                            <button type="button" onclick="switchToStyle()">Style</button>
                            <button type="button" onclick="deleteCurrentCard()">Delete</button>
                        </div>
                    </div>
                    <button type="button" onclick="closeCardModal()">&#10005;</button>
                </div>
            </div>
            <p id="view-dates" style="font-size:12px;color:#888;"></p>
            <p id="view-owner" style="font-size:12px;color:#666;"></p>
            <div id="view-tags"></div>
            <p id="view-description"></p>
            <div id="view-checklist"></div>
        </div>

        <div id="card-edit-screen" style="display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <button type="button" onclick="requestCloseEdit()">&#10005;</button>
                <h3>Edit card</h3>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" onclick="switchToStyle()" title="Card colors">&#128396;</button>
                    <button type="button" onclick="saveCard()">Save</button>
                </div>
            </div>

            <label>Title</label><br>
            <input type="text" id="detail-title" maxlength="200" style="width:100%;"><br>

            <label>Due date</label><br>
            <input type="date" id="detail-due-date"><br>

            <label>Owner</label><br>
            <div id="detail-owner-display"></div>
            <select id="detail-owner-select" style="width:100%;">
                <option value="">Unassigned</option>
                <?php foreach ($boardMembers as $member): ?>
                    <option value="<?php echo (int)$member['id']; ?>"><?php echo htmlspecialchars($member['username']); ?></option>
                <?php endforeach; ?>
            </select><br>

            <label>Project</label><br>
            <div id="detail-project-tag"></div>
            <div class="autocomplete-wrap">
                <input type="text" id="project-input" placeholder="Type a project name" autocomplete="off">
                <div class="autocomplete-list" id="project-suggestions"></div>
            </div>

            <label>Categories</label><br>
            <div id="detail-categories"></div>
            <div class="autocomplete-wrap">
                <input type="text" id="category-input" placeholder="Type a category name and press enter" autocomplete="off">
                <div class="autocomplete-list" id="category-suggestions"></div>
            </div>

            <label>Description</label><br>
            <textarea id="detail-description" style="width:100%;" rows="4"></textarea><br>

            <label>Checklist</label><br>
            <div id="detail-checklist"></div>
            <input type="text" id="new-checklist-item" placeholder="New item" maxlength="300">
            <button type="button" onclick="addChecklistItem()">Add</button>
        </div>

        <div id="card-style-screen" style="display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <button type="button" onclick="requestCloseStyle()">&#10005;</button>
                <h3>Card colors</h3>
                <button type="button" onclick="saveCardStyle()">Save</button>
            </div>

            <div id="style-preview" style="border-radius:6px;padding:10px;margin:10px 0;border:1px solid #ccc;">
                <div style="font-size:11px;">Preview</div>
                <div id="style-preview-title">Card title</div>
            </div>

            <label>Background color</label><br>
            <input type="color" id="style-bg" oninput="updateStylePreview()"><br>
            <label>Border color</label><br>
            <input type="color" id="style-border" oninput="updateStylePreview()"><br>
            <label>Border style</label><br>
            <select id="style-border-style" onchange="updateStylePreview()">
                <option value="solid">Solid</option>
                <option value="dashed">Dashed</option>
                <option value="dotted">Dotted</option>
                <option value="none">None</option>
            </select><br>
            <label>Border radius (px)</label><br>
            <input type="number" id="style-border-radius" min="0" max="40" oninput="updateStylePreview()"><br>
            <label>Shadow offset X (px)</label><br>
            <input type="number" id="style-shadow-x" oninput="updateStylePreview()"><br>
            <label>Shadow offset Y (px)</label><br>
            <input type="number" id="style-shadow-y" oninput="updateStylePreview()"><br>
            <label>Shadow color</label><br>
            <input type="color" id="style-shadow-color" oninput="updateStylePreview()"><br>
            <label>Text color</label><br>
            <input type="color" id="style-text" oninput="updateStylePreview()"><br>
            <label>Font</label><br>
            <select id="style-font-family" onchange="updateStylePreview()">
                <option value="Inter">Inter</option>
                <option value="Roboto">Roboto</option>
                <option value="Open Sans">Open Sans</option>
                <option value="Lato">Lato</option>
                <option value="Montserrat">Montserrat</option>
                <option value="Poppins">Poppins</option>
                <option value="Nunito">Nunito</option>
                <option value="Merriweather">Merriweather</option>
                <option value="Playfair Display">Playfair Display</option>
                <option value="Source Code Pro">Source Code Pro</option>
            </select><br>
            <label>Font size (px)</label><br>
            <input type="number" id="style-font-size" min="8" max="40" oninput="updateStylePreview()"><br>
            <label>Text decoration</label><br>
            <select id="style-text-decoration" onchange="updateStylePreview()">
                <option value="none">None</option>
                <option value="underline">Underline</option>
                <option value="line-through">Line through</option>
            </select><br>
            <label>Text case</label><br>
            <select id="style-text-transform" onchange="updateStylePreview()">
                <option value="none">Normal</option>
                <option value="uppercase">Uppercase</option>
                <option value="lowercase">Lowercase</option>
                <option value="capitalize">Capitalize</option>
            </select><br>
            <label>Letter spacing (px)</label><br>
            <input type="number" id="style-letter-spacing" step="0.1" oninput="updateStylePreview()"><br>
        </div>

    </div>
</div>

<div class="modal-overlay" id="swatch-popover-overlay" style="background:transparent;" onclick="document.getElementById('swatch-popover-overlay').style.display='none'">
    <div class="modal-box" id="swatch-popover-box" style="position:absolute;width:220px;padding:12px;" onclick="event.stopPropagation()">
        <div style="display:flex;justify-content:space-between;">
            <strong style="font-size:13px;">Colors</strong>
            <button type="button" onclick="document.getElementById('swatch-popover-overlay').style.display='none'">&#10005;</button>
        </div>
        <label>Text color</label><br>
        <input type="color" id="swatch-text-color"><br>
        <label>Background color</label><br>
        <input type="color" id="swatch-bg-color"><br>
        <button type="button" onclick="saveSwatch()" style="margin-top:8px;">Save</button>
    </div>
</div>

<script>
let currentCardId = null;
let currentColumnId = null;
let isAddMode = false;
let originalCard = null;
let staged = {};
let stagedCategories = [];
let stagedProject = null;
let stagedChecklist = [];
let tempChecklistCounter = 0;
let swatchTarget = null;
let lastCanQuickEdit = false;

// Overlay background click. View screen closes immediately since it holds no editable
// state to lose. Edit and style screens hold unsaved input, so a background click there
// routes through the same confirmation as the x button rather than closing outright.
function handleOverlayClick(evt, overlayId) {
    if (evt.target.id !== overlayId) return;
    if (document.getElementById('card-view-screen').style.display !== 'none') {
        closeCardModal();
    } else if (document.getElementById('card-edit-screen').style.display !== 'none') {
        requestCloseEdit();
    } else if (document.getElementById('card-style-screen').style.display !== 'none') {
        requestCloseStyle();
    }
}

function requestCloseEdit() {
    if (confirm('Discard unsaved changes to this card?')) {
        closeCardModal();
    }
}

function requestCloseStyle() {
    if (confirm('Discard unsaved color changes?')) {
        backFromStyle();
    }
}

function openCardAdd(columnId) {
    isAddMode = true;
    currentCardId = null;
    currentColumnId = columnId;
    staged = { title: '', due_date: '', description: '', owner_user_id: null };
    stagedCategories = [];
    stagedProject = null;
    stagedChecklist = [];
    tempChecklistCounter = 0;

    document.getElementById('detail-title').value = '';
    document.getElementById('detail-due-date').value = '';
    document.getElementById('detail-description').value = '';
    renderOwnerDisplay();
    renderCategoryTags();
    renderProjectTag();
    renderChecklistLocal();

    document.getElementById('card-view-screen').style.display = 'none';
    document.getElementById('card-edit-screen').style.display = 'block';
    document.getElementById('card-style-screen').style.display = 'none';
    document.getElementById('card-modal-overlay').style.display = 'flex';
}

function openCardView(cardId) {
    isAddMode = false;
    currentCardId = cardId;
    fetch('card_detail.php?card_id=' + cardId + '&board_id=' + boardId)
        .then(r => r.json())
        .then(res => {
            if (!res.success) { alert(res.error); return; }
            originalCard = res.card;
            lastCanQuickEdit = res.can_quick_edit;

            document.getElementById('view-title').textContent = res.card.title;
            document.getElementById('view-dates').textContent = 'Created ' + res.card.created_date + (res.card.due_date ? ', due ' + res.card.due_date : '');
            document.getElementById('view-owner').textContent = res.card.owner_username ? ('Owner: ' + res.card.owner_username) : '';
            document.getElementById('view-description').textContent = res.card.description || '';

            const tagsDiv = document.getElementById('view-tags');
            tagsDiv.innerHTML = '';
            res.categories.forEach(cat => {
                const span = document.createElement('span');
                span.className = 'tag';
                span.style.color = cat.text_color;
                span.style.background = cat.bg_color;
                span.textContent = cat.name;
                if (lastCanQuickEdit) {
                    span.onclick = (evt) => openSwatchPopover(evt, { type: 'category', id: cat.id }, cat.text_color, cat.bg_color);
                }
                tagsDiv.appendChild(span);
            });
            if (res.card.project_name) {
                const span = document.createElement('span');
                span.className = 'tag';
                span.style.color = res.card.project_text_color;
                span.style.background = res.card.project_bg_color;
                span.textContent = res.card.project_name;
                if (lastCanQuickEdit) {
                    span.onclick = (evt) => openSwatchPopover(evt, { type: 'project', id: res.card.project_id }, res.card.project_text_color, res.card.project_bg_color);
                }
                tagsDiv.appendChild(span);
            }

            const checklistDiv = document.getElementById('view-checklist');
            checklistDiv.innerHTML = '';
            res.checklist.forEach(item => {
                const row = document.createElement('div');
                row.className = 'checklist-item' + (item.is_checked ? ' checked' : '');
                const span = document.createElement('span');
                span.className = 'item-text';
                span.textContent = (item.is_checked ? 'Done: ' : '') + item.content;
                row.appendChild(span);
                checklistDiv.appendChild(row);
            });

            document.getElementById('card-view-screen').style.display = 'block';
            document.getElementById('card-edit-screen').style.display = 'none';
            document.getElementById('card-style-screen').style.display = 'none';
            document.getElementById('card-modal-overlay').style.display = 'flex';
        });
}

function switchToEdit() {
    fetch('card_detail.php?card_id=' + currentCardId + '&board_id=' + boardId)
        .then(r => r.json())
        .then(res => {
            if (!res.success) { alert(res.error); return; }
            isAddMode = false;
            staged = {
                title: res.card.title,
                due_date: res.card.due_date || '',
                description: res.card.description || '',
                owner_user_id: res.card.owner_user_id || null
            };
            stagedCategories = res.categories.slice();
            stagedProject = res.card.project_id ? {
                id: res.card.project_id,
                name: res.card.project_name,
                text_color: res.card.project_text_color,
                bg_color: res.card.project_bg_color
            } : null;

            document.getElementById('detail-title').value = staged.title;
            document.getElementById('detail-due-date').value = staged.due_date;
            document.getElementById('detail-description').value = staged.description;
            renderOwnerDisplay();
            renderCategoryTags();
            renderProjectTag();
            renderChecklist(res.checklist);

            document.getElementById('card-view-screen').style.display = 'none';
            document.getElementById('card-edit-screen').style.display = 'block';
        });
}

function switchToStyle() {
    if (isAddMode) {
        alert('Save the card first before setting its colors.');
        return;
    }
    fetch('card_detail.php?card_id=' + currentCardId + '&board_id=' + boardId)
        .then(r => r.json())
        .then(res => {
            const theme = res.theme || {};
            document.getElementById('style-bg').value = theme.background_color || '#ffffff';
            document.getElementById('style-border').value = theme.border_color || '#dddddd';
            document.getElementById('style-border-style').value = theme.border_style || 'solid';
            document.getElementById('style-border-radius').value = theme.border_radius || 6;
            document.getElementById('style-shadow-x').value = theme.shadow_offset_x || 0;
            document.getElementById('style-shadow-y').value = theme.shadow_offset_y || 0;
            document.getElementById('style-shadow-color').value = theme.shadow_color || '#cccccc';
            document.getElementById('style-text').value = theme.text_color || '#000000';
            document.getElementById('style-font-family').value = theme.font_family || 'Inter';
            document.getElementById('style-font-size').value = theme.font_size || 13;
            document.getElementById('style-text-decoration').value = theme.text_decoration || 'none';
            document.getElementById('style-text-transform').value = theme.text_transform || 'none';
            document.getElementById('style-letter-spacing').value = theme.letter_spacing || 0;

            updateStylePreview();
            document.getElementById('card-view-screen').style.display = 'none';
            document.getElementById('card-edit-screen').style.display = 'none';
            document.getElementById('card-style-screen').style.display = 'block';
        });
}

function updateStylePreview() {
    const preview = document.getElementById('style-preview');
    const title = document.getElementById('style-preview-title');
    preview.style.background = document.getElementById('style-bg').value;
    preview.style.borderColor = document.getElementById('style-border').value;
    preview.style.borderStyle = document.getElementById('style-border-style').value;
    preview.style.borderWidth = '1px';
    preview.style.borderRadius = document.getElementById('style-border-radius').value + 'px';
    const shadowX = document.getElementById('style-shadow-x').value || 0;
    const shadowY = document.getElementById('style-shadow-y').value || 0;
    preview.style.boxShadow = shadowX + 'px ' + shadowY + 'px 0 ' + document.getElementById('style-shadow-color').value;
    title.style.color = document.getElementById('style-text').value;
    title.style.fontFamily = "'" + document.getElementById('style-font-family').value + "'";
    title.style.fontSize = document.getElementById('style-font-size').value + 'px';
    title.style.textDecoration = document.getElementById('style-text-decoration').value;
    title.style.textTransform = document.getElementById('style-text-transform').value;
    title.style.letterSpacing = document.getElementById('style-letter-spacing').value + 'px';
}

function backFromStyle() {
    document.getElementById('card-style-screen').style.display = 'none';
    document.getElementById('card-edit-screen').style.display = 'block';
}

function saveCardStyle() {
    postAction('theme_actions.php', {
        action: 'save_card_theme',
        card_id: currentCardId,
        background_color: document.getElementById('style-bg').value,
        border_color: document.getElementById('style-border').value,
        border_style: document.getElementById('style-border-style').value,
        border_radius: document.getElementById('style-border-radius').value,
        shadow_offset_x: document.getElementById('style-shadow-x').value,
        shadow_offset_y: document.getElementById('style-shadow-y').value,
        shadow_color: document.getElementById('style-shadow-color').value,
        text_color: document.getElementById('style-text').value,
        font_family: document.getElementById('style-font-family').value,
        font_size: document.getElementById('style-font-size').value,
        text_decoration: document.getElementById('style-text-decoration').value,
        text_transform: document.getElementById('style-text-transform').value,
        letter_spacing: document.getElementById('style-letter-spacing').value
    }).then(res => {
        if (res.success) { location.reload(); } else { alert('Save failed: ' + res.error); }
    }).catch(err => {
        alert('Request failed before reaching the server. Check the browser console for details.');
        console.error(err);
    });
}

function deleteCurrentCard() {
    if (!confirm('Delete this card?')) return;
    postAction('card_actions.php', { action: 'delete_card', card_id: currentCardId }).then(res => {
        if (res.success) { location.reload(); } else { alert(res.error); }
    });
}

function renderCategoryTags() {
    const div = document.getElementById('detail-categories');
    div.innerHTML = '';
    stagedCategories.forEach(cat => {
        const span = document.createElement('span');
        span.className = 'tag';
        span.style.color = cat.text_color;
        span.style.background = cat.bg_color;
        const label = document.createElement('span');
        label.textContent = cat.name + ' ';
        label.onclick = (evt) => openSwatchPopover(evt, { type: 'category', id: cat.id }, cat.text_color, cat.bg_color);
        const x = document.createElement('span');
        x.className = 'tag-remove';
        x.textContent = 'x';
        x.onclick = () => { stagedCategories = stagedCategories.filter(c => c.id !== cat.id); renderCategoryTags(); };
        span.appendChild(label);
        span.appendChild(x);
        div.appendChild(span);
    });
}

function renderProjectTag() {
    const div = document.getElementById('detail-project-tag');
    div.innerHTML = '';
    if (!stagedProject) return;
    const span = document.createElement('span');
    span.className = 'tag';
    span.style.color = stagedProject.text_color;
    span.style.background = stagedProject.bg_color;
    const label = document.createElement('span');
    label.textContent = stagedProject.name + ' ';
    label.onclick = (evt) => openSwatchPopover(evt, { type: 'project', id: stagedProject.id }, stagedProject.text_color, stagedProject.bg_color);
    const x = document.createElement('span');
    x.className = 'tag-remove';
    x.textContent = 'x';
    x.onclick = () => { stagedProject = null; renderProjectTag(); };
    span.appendChild(label);
    span.appendChild(x);
    div.appendChild(span);
}

function openSwatchPopover(evt, target, textColor, bgColor) {
    evt.stopPropagation();
    swatchTarget = target;
    document.getElementById('swatch-text-color').value = textColor;
    document.getElementById('swatch-bg-color').value = bgColor;
    const box = document.getElementById('swatch-popover-box');
    box.style.left = evt.pageX + 'px';
    box.style.top = evt.pageY + 'px';
    document.getElementById('swatch-popover-overlay').style.display = 'block';
}

function saveSwatch() {
    const textColor = document.getElementById('swatch-text-color').value;
    const bgColor = document.getElementById('swatch-bg-color').value;
    const endpoint = swatchTarget.type === 'category' ? 'category_actions.php' : 'project_actions.php';
    const idField = swatchTarget.type === 'category' ? 'category_id' : 'project_id';

    postAction(endpoint, { action: 'update_color', [idField]: swatchTarget.id, text_color: textColor, bg_color: bgColor }).then(res => {
        if (!res.success) { alert(res.error); return; }
        document.getElementById('swatch-popover-overlay').style.display = 'none';
        location.reload();
    });
}

document.getElementById('category-input').addEventListener('keyup', function(evt) {
    const query = this.value.trim();
    if (evt.key === 'Enter') {
        if (query === '') return;
        postAction('category_actions.php', { action: 'find_or_create', name: query }).then(res => {
            if (res.success) {
                if (!stagedCategories.find(c => c.id === res.category.id)) {
                    stagedCategories.push(res.category);
                    renderCategoryTags();
                }
                document.getElementById('category-input').value = '';
                document.getElementById('category-suggestions').style.display = 'none';
            } else { alert(res.error); }
        });
        return;
    }
    if (query === '') { document.getElementById('category-suggestions').style.display = 'none'; return; }
    postAction('category_actions.php', { action: 'search', query: query }).then(res => {
        const list = document.getElementById('category-suggestions');
        list.innerHTML = '';
        if (!res.success || res.categories.length === 0) { list.style.display = 'none'; return; }
        res.categories.forEach(cat => {
            const item = document.createElement('div');
            item.textContent = cat.name;
            item.onclick = () => {
                if (!stagedCategories.find(c => c.id === cat.id)) { stagedCategories.push(cat); renderCategoryTags(); }
                document.getElementById('category-input').value = '';
                list.style.display = 'none';
            };
            list.appendChild(item);
        });
        list.style.display = 'block';
    });
});

document.getElementById('project-input').addEventListener('keyup', function(evt) {
    const query = this.value.trim();
    if (evt.key === 'Enter') {
        if (query === '') return;
        postAction('project_actions.php', { action: 'find_or_create', name: query }).then(res => {
            if (res.success) {
                stagedProject = res.project;
                renderProjectTag();
                document.getElementById('project-input').value = '';
                document.getElementById('project-suggestions').style.display = 'none';
            } else { alert(res.error); }
        });
        return;
    }
    if (query === '') { document.getElementById('project-suggestions').style.display = 'none'; return; }
    postAction('project_actions.php', { action: 'search', query: query }).then(res => {
        const list = document.getElementById('project-suggestions');
        list.innerHTML = '';
        if (!res.success || res.projects.length === 0) { list.style.display = 'none'; return; }
        res.projects.forEach(proj => {
            const item = document.createElement('div');
            item.textContent = proj.name;
            item.onclick = () => {
                stagedProject = proj;
                renderProjectTag();
                document.getElementById('project-input').value = '';
                list.style.display = 'none';
            };
            list.appendChild(item);
        });
        list.style.display = 'block';
    });
});

function renderOwnerDisplay() {
    const select = document.getElementById('detail-owner-select');
    if (currentUserIsTeamMember) {
        select.style.display = 'none';
        const displayDiv = document.getElementById('detail-owner-display');
        displayDiv.innerHTML = '';
        const ownerId = staged.owner_user_id;
        const btn = document.createElement('button');
        btn.type = 'button';
        if (!ownerId) {
            btn.textContent = 'Claim this card';
            btn.onclick = () => { staged.owner_user_id = currentUserId; renderOwnerDisplay(); };
        } else if (ownerId === currentUserId) {
            btn.textContent = 'Release ownership';
            btn.onclick = () => { staged.owner_user_id = null; renderOwnerDisplay(); };
        } else {
            displayDiv.textContent = 'Owned by someone else on this board.';
            return;
        }
        displayDiv.appendChild(btn);
    } else {
        select.style.display = 'block';
        select.value = staged.owner_user_id || '';
        select.onchange = () => { staged.owner_user_id = select.value ? parseInt(select.value) : null; };
    }
}

// Checklist rendering when editing an already saved card, backed by real server rows.
function renderChecklist(items) {
    const checklistDiv = document.getElementById('detail-checklist');
    checklistDiv.innerHTML = '';
    items.forEach(item => {
        const row = document.createElement('div');
        row.className = 'checklist-item' + (item.is_checked ? ' checked' : '');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.checked = !!item.is_checked;
        checkbox.onchange = () => toggleChecklistItem(item.id);
        const span = document.createElement('span');
        span.className = 'item-text';
        span.textContent = item.content;
        const del = document.createElement('span');
        del.className = 'tag-remove';
        del.textContent = 'x';
        del.onclick = () => deleteChecklistItem(item.id);
        row.appendChild(checkbox);
        row.appendChild(span);
        row.appendChild(del);
        checklistDiv.appendChild(row);
    });
}

// Checklist rendering for a card that does not exist in the database yet, backed by
// a local array only, persisted to real rows once the card is actually saved.
function renderChecklistLocal() {
    const checklistDiv = document.getElementById('detail-checklist');
    checklistDiv.innerHTML = '';
    stagedChecklist.forEach(item => {
        const row = document.createElement('div');
        row.className = 'checklist-item' + (item.is_checked ? ' checked' : '');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.checked = !!item.is_checked;
        checkbox.onchange = () => {
            item.is_checked = !item.is_checked;
            renderChecklistLocal();
        };
        const span = document.createElement('span');
        span.className = 'item-text';
        span.textContent = item.content;
        const del = document.createElement('span');
        del.className = 'tag-remove';
        del.textContent = 'x';
        del.onclick = () => {
            stagedChecklist = stagedChecklist.filter(i => i.tempId !== item.tempId);
            renderChecklistLocal();
        };
        row.appendChild(checkbox);
        row.appendChild(span);
        row.appendChild(del);
        checklistDiv.appendChild(row);
    });
}

function refreshChecklistOnly() {
    if (isAddMode) return;
    fetch('card_detail.php?card_id=' + currentCardId + '&board_id=' + boardId)
        .then(r => r.json())
        .then(res => { if (res.success) { renderChecklist(res.checklist); } });
}

function addChecklistItem() {
    const content = document.getElementById('new-checklist-item').value;
    if (!content) return;

    if (isAddMode) {
        tempChecklistCounter++;
        stagedChecklist.push({ tempId: tempChecklistCounter, content: content, is_checked: false });
        document.getElementById('new-checklist-item').value = '';
        renderChecklistLocal();
        return;
    }

    postAction('card_actions.php', { action: 'add_checklist_item', card_id: currentCardId, content: content }).then(res => {
        if (res.success) { document.getElementById('new-checklist-item').value = ''; refreshChecklistOnly(); }
    });
}

function toggleChecklistItem(itemId) {
    postAction('card_actions.php', { action: 'toggle_checklist_item', item_id: itemId }).then(res => {
        if (res.success) { refreshChecklistOnly(); }
    });
}

function deleteChecklistItem(itemId) {
    postAction('card_actions.php', { action: 'delete_checklist_item', item_id: itemId }).then(res => {
        if (res.success) { refreshChecklistOnly(); }
    });
}

function closeCardModal() {
    document.getElementById('card-modal-overlay').style.display = 'none';
}

function saveCard() {
    staged.title = document.getElementById('detail-title').value;
    staged.due_date = document.getElementById('detail-due-date').value;
    staged.description = document.getElementById('detail-description').value;

    if (!staged.title) { alert('Enter a title.'); return; }

    const finishSave = (cardId, isNewCard) => {
        const calls = [];
        calls.push(postAction('card_actions.php', { action: 'update_due_date', card_id: cardId, due_date: staged.due_date }));
        calls.push(postAction('card_actions.php', { action: 'update_description', card_id: cardId, description: staged.description }));
        calls.push(postAction('card_actions.php', { action: 'update_owner', card_id: cardId, owner_user_id: staged.owner_user_id }));
        calls.push(postAction('card_actions.php', { action: 'update_project', card_id: cardId, project_id: stagedProject ? stagedProject.id : null }));
        stagedCategories.forEach(cat => {
            calls.push(postAction('card_actions.php', { action: 'add_category_to_card', card_id: cardId, category_id: cat.id }));
        });

        if (isNewCard) {
            stagedChecklist.forEach(item => {
                const addPromise = postAction('card_actions.php', { action: 'add_checklist_item', card_id: cardId, content: item.content })
                    .then(addRes => {
                        if (addRes.success && item.is_checked) {
                            return postAction('card_actions.php', { action: 'toggle_checklist_item', item_id: addRes.item_id });
                        }
                    });
                calls.push(addPromise);
            });
        }

        Promise.all(calls).then(() => { document.getElementById('card-modal-overlay').style.display = 'none'; location.reload(); });
    };

    if (isAddMode) {
        postAction('card_actions.php', { action: 'add_card', column_id: currentColumnId, title: staged.title, due_date: staged.due_date }).then(res => {
            if (!res.success) { alert(res.error); return; }
            finishSave(res.card_id, true);
        });
    } else {
        postAction('card_actions.php', { action: 'update_title', card_id: currentCardId, title: staged.title }).then(() => {
            fetch('card_detail.php?card_id=' + currentCardId + '&board_id=' + boardId)
                .then(r => r.json())
                .then(freshRes => {
                    const beforeCategoryIds = freshRes.categories.map(c => c.id);
                    const afterCategoryIds = stagedCategories.map(c => c.id);
                    const calls = [];

                    calls.push(postAction('card_actions.php', { action: 'update_due_date', card_id: currentCardId, due_date: staged.due_date }));
                    calls.push(postAction('card_actions.php', { action: 'update_description', card_id: currentCardId, description: staged.description }));
                    calls.push(postAction('card_actions.php', { action: 'update_owner', card_id: currentCardId, owner_user_id: staged.owner_user_id }));
                    calls.push(postAction('card_actions.php', { action: 'update_project', card_id: currentCardId, project_id: stagedProject ? stagedProject.id : null }));

                    afterCategoryIds.filter(id => !beforeCategoryIds.includes(id)).forEach(id => {
                        calls.push(postAction('card_actions.php', { action: 'add_category_to_card', card_id: currentCardId, category_id: id }));
                    });
                    beforeCategoryIds.filter(id => !afterCategoryIds.includes(id)).forEach(id => {
                        calls.push(postAction('card_actions.php', { action: 'remove_category_from_card', card_id: currentCardId, category_id: id }));
                    });

                    Promise.all(calls).then(() => { document.getElementById('card-modal-overlay').style.display = 'none'; location.reload(); });
                });
        });
    }
}
</script>