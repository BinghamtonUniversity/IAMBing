var collision_modal = new gform(
    {
        "fields": [
            { name: 'output', value: '', type: 'output', label: '' }
        ],
        "title": "Compare Unique IDs",
        "actions": []
    }
);

var compare_unique_ids_template = `
<div class="alert alert-info">
    Comparing unique IDs for <strong>{{id_name}}</strong> = <strong>{{id_value}}</strong>
</div>
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Unique ID</th>
            <th>Attempted ({{attempted_label}})</th>
            <th>Existing ({{conflicting_label}})</th>
        </tr>
    </thead>
    <tbody>
        {{#rows}}
            <tr class="{{row_class}}">
                <td><strong>{{key}}</strong></td>
                <td>{{attempted_value}}</td>
                <td>{{existing_value}}</td>
            </tr>
        {{/rows}}
    </tbody>
</table>
<h4>Raw JSON</h4>
<div class="row">
    <div class="col-sm-6">
        <strong>Attempted (New)</strong>
        <pre style="max-height:220px;overflow:auto;">{{attempted_json}}</pre>
    </div>
    <div class="col-sm-6">
        <strong>Existing (Conflicting)</strong>
        <pre style="max-height:220px;overflow:auto;">{{existing_json}}</pre>
    </div>
</div>
`;

function parseUniqueIdsObject(raw) {
    if (!raw) {
        return {};
    }
    if (typeof raw === 'string') {
        try {
            var parsed = JSON.parse(raw);
            return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
            return {};
        }
    }
    return (typeof raw === 'object') ? raw : {};
}

function openCompareUniqueIdsModal(attrs) {
    var attemptedIds = parseUniqueIdsObject(attrs.new_unique_ids);
    var existingIds = parseUniqueIdsObject(attrs.existing_unique_ids);

    var keys = _.union(_.keys(attemptedIds), _.keys(existingIds)).sort();
    var rows = _.map(keys, function(key) {
        var hasAttempted = _.has(attemptedIds, key) && attemptedIds[key] !== null && attemptedIds[key] !== '';
        var hasExisting = _.has(existingIds, key) && existingIds[key] !== null && existingIds[key] !== '';
        var attemptedVal = hasAttempted ? String(attemptedIds[key]) : '—';
        var existingVal = hasExisting ? String(existingIds[key]) : '—';

        var rowClass = '';
        if (hasAttempted && hasExisting && attemptedVal !== existingVal) {
            rowClass = 'danger';
        } else if (hasAttempted !== hasExisting) {
            rowClass = 'warning';
        } else if (key === attrs.id_name) {
            rowClass = 'info';
        }

        return {
            key: key,
            attempted_value: attemptedVal,
            existing_value: existingVal,
            row_class: rowClass
        };
    });

    var attemptedLabel = attrs.attempted_name
        ? (attrs.attempted_name + (attrs.attempted_identity_id ? ' #' + attrs.attempted_identity_id : ''))
        : (attrs.attempted_identity_id ? 'Identity #' + attrs.attempted_identity_id : 'New Identity');

    var conflictingLabel = attrs.conflicting_name
        ? attrs.conflicting_name
        : ('Identity #' + attrs.conflicting_identity_id);

    var html = Ractive({
        template: compare_unique_ids_template,
        data: {
            id_name: attrs.id_name,
            id_value: attrs.id_value,
            attempted_label: attemptedLabel,
            conflicting_label: conflictingLabel,
            rows: rows,
            attempted_json: JSON.stringify(attemptedIds, null, 2),
            existing_json: JSON.stringify(existingIds, null, 2)
        }
    }).toHTML();

    collision_modal.modal().set({ output: html });
}

ajax.get('/api/identity_collisions', function(data) {
    var collision_form_fields = [
        { type: "hidden", name: "id" },
        { type: "text", name: "id_name", label: "ID Name" },
        { type: "text", name: "id_value", label: "ID Value" },
        { type: "text", name: "attempted_first_name", label: "Attempted First Name" },
        { type: "text", name: "attempted_last_name", label: "Attempted Last Name" },
        { type: "text", name: "attempted_identity_id", label: "Attempted Identity ID" },
        { type: "text", name: "conflicting_name", label: "Existing Identity" },
        { type: "text", name: "last_occurred_at", label: "Last Occurred" }
    ];

    gdg = new GrapheneDataGrid({
        el: '#adminDataGrid',
        name: 'identity_collisions',
        search: false,
        columns: false,
        upload: false,
        download: false,
        title: 'Identity Collisions',
        entries: [],
        sortBy: 'last_occurred_at',
        actions: actions,
        count: 50,
        schema: collision_form_fields,
        data: data
    }).on('click', function(event) {
        openCompareUniqueIdsModal(event.model.attributes);
    }).on('view_attempted', function(event) {
        var models = event.grid.getSelected();
        if (models.length !== 1) {
            toastr.warning("Please select a single collision record.");
            return;
        }
        var attrs = models[0].attributes;
        if (!attrs.attempted_identity_id || !attrs.attempted_exists) {
            toastr.warning("No existing attempted identity record is available for this collision.");
            return;
        }
        window.location = '/identities/' + attrs.attempted_identity_id;
    }).on('view_conflicting', function(event) {
        var models = event.grid.getSelected();
        if (models.length !== 1) {
            toastr.warning("Please select a single collision record.");
            return;
        }
        var attrs = models[0].attributes;
        if (!attrs.conflicting_identity_id || !attrs.conflicting_exists) {
            toastr.warning("The conflicting identity record no longer exists.");
            return;
        }
        window.location = '/identities/' + attrs.conflicting_identity_id;
    }).on('model:deleted', function(grid_event) {
        ajax.delete('/api/identity_collisions/' + grid_event.model.attributes.id, {}, function(data) {
            toastr.success("Collision record deleted.");
        }, function(data) {
            toastr.error("Failed to delete collision record.");
            grid_event.model.undo();
        });
    });

    app.click('.compare-unique-ids-btn', function(e) {
        e.stopPropagation();
        var tr = $(e.currentTarget).closest('tr')[0];
        var rowModel = (gdg && typeof gdg.getModel === 'function') ? gdg.getModel(tr) : null;
        if (rowModel && rowModel.attributes) {
            openCompareUniqueIdsModal(rowModel.attributes);
            return;
        }
        var selected = gdg.getSelected();
        if (selected.length === 1) {
            openCompareUniqueIdsModal(selected[0].attributes);
        }
    });
});