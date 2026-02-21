import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\NoteController::index
* @see app/Http/Controllers/Api/NoteController.php:16
* @route '/api/notes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/notes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\NoteController::index
* @see app/Http/Controllers/Api/NoteController.php:16
* @route '/api/notes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::index
* @see app/Http/Controllers/Api/NoteController.php:16
* @route '/api/notes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NoteController::index
* @see app/Http/Controllers/Api/NoteController.php:16
* @route '/api/notes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\NoteController::show
* @see app/Http/Controllers/Api/NoteController.php:171
* @route '/api/notes/{note}'
*/
export const show = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/notes/{note}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\NoteController::show
* @see app/Http/Controllers/Api/NoteController.php:171
* @route '/api/notes/{note}'
*/
show.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { note: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { note: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            note: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        note: typeof args.note === 'object'
        ? args.note.id
        : args.note,
    }

    return show.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::show
* @see app/Http/Controllers/Api/NoteController.php:171
* @route '/api/notes/{note}'
*/
show.get = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NoteController::show
* @see app/Http/Controllers/Api/NoteController.php:171
* @route '/api/notes/{note}'
*/
show.head = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\NoteController::store
* @see app/Http/Controllers/Api/NoteController.php:98
* @route '/api/notes'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/notes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\NoteController::store
* @see app/Http/Controllers/Api/NoteController.php:98
* @route '/api/notes'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::store
* @see app/Http/Controllers/Api/NoteController.php:98
* @route '/api/notes'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NoteController::deleted
* @see app/Http/Controllers/Api/NoteController.php:447
* @route '/api/notes/deleted'
*/
export const deleted = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: deleted.url(options),
    method: 'get',
})

deleted.definition = {
    methods: ["get","head"],
    url: '/api/notes/deleted',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\NoteController::deleted
* @see app/Http/Controllers/Api/NoteController.php:447
* @route '/api/notes/deleted'
*/
deleted.url = (options?: RouteQueryOptions) => {
    return deleted.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::deleted
* @see app/Http/Controllers/Api/NoteController.php:447
* @route '/api/notes/deleted'
*/
deleted.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: deleted.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NoteController::deleted
* @see app/Http/Controllers/Api/NoteController.php:447
* @route '/api/notes/deleted'
*/
deleted.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: deleted.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
const update13062e119cea906e50fb78c18af4a560 = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update13062e119cea906e50fb78c18af4a560.url(args, options),
    method: 'put',
})

update13062e119cea906e50fb78c18af4a560.definition = {
    methods: ["put"],
    url: '/api/notes/{note}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
update13062e119cea906e50fb78c18af4a560.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { note: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { note: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            note: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        note: typeof args.note === 'object'
        ? args.note.id
        : args.note,
    }

    return update13062e119cea906e50fb78c18af4a560.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
update13062e119cea906e50fb78c18af4a560.put = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update13062e119cea906e50fb78c18af4a560.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
const update13062e119cea906e50fb78c18af4a560 = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update13062e119cea906e50fb78c18af4a560.url(args, options),
    method: 'patch',
})

update13062e119cea906e50fb78c18af4a560.definition = {
    methods: ["patch"],
    url: '/api/notes/{note}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
update13062e119cea906e50fb78c18af4a560.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { note: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { note: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            note: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        note: typeof args.note === 'object'
        ? args.note.id
        : args.note,
    }

    return update13062e119cea906e50fb78c18af4a560.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::update
* @see app/Http/Controllers/Api/NoteController.php:201
* @route '/api/notes/{note}'
*/
update13062e119cea906e50fb78c18af4a560.patch = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update13062e119cea906e50fb78c18af4a560.url(args, options),
    method: 'patch',
})

export const update = {
    '/api/notes/{note}': update13062e119cea906e50fb78c18af4a560,
    '/api/notes/{note}': update13062e119cea906e50fb78c18af4a560,
}

/**
* @see \App\Http\Controllers\Api\NoteController::destroy
* @see app/Http/Controllers/Api/NoteController.php:299
* @route '/api/notes/{note}'
*/
export const destroy = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/api/notes/{note}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\NoteController::destroy
* @see app/Http/Controllers/Api/NoteController.php:299
* @route '/api/notes/{note}'
*/
destroy.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { note: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { note: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            note: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        note: typeof args.note === 'object'
        ? args.note.id
        : args.note,
    }

    return destroy.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::destroy
* @see app/Http/Controllers/Api/NoteController.php:299
* @route '/api/notes/{note}'
*/
destroy.delete = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\NoteController::restore
* @see app/Http/Controllers/Api/NoteController.php:486
* @route '/api/notes/{noteId}/restore'
*/
export const restore = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore.url(args, options),
    method: 'post',
})

restore.definition = {
    methods: ["post"],
    url: '/api/notes/{noteId}/restore',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\NoteController::restore
* @see app/Http/Controllers/Api/NoteController.php:486
* @route '/api/notes/{noteId}/restore'
*/
restore.url = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { noteId: args }
    }

    if (Array.isArray(args)) {
        args = {
            noteId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        noteId: args.noteId,
    }

    return restore.definition.url
            .replace('{noteId}', parsedArgs.noteId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::restore
* @see app/Http/Controllers/Api/NoteController.php:486
* @route '/api/notes/{noteId}/restore'
*/
restore.post = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NoteController::permanentDestroy
* @see app/Http/Controllers/Api/NoteController.php:508
* @route '/api/notes/{noteId}/permanent'
*/
export const permanentDestroy = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: permanentDestroy.url(args, options),
    method: 'delete',
})

permanentDestroy.definition = {
    methods: ["delete"],
    url: '/api/notes/{noteId}/permanent',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\NoteController::permanentDestroy
* @see app/Http/Controllers/Api/NoteController.php:508
* @route '/api/notes/{noteId}/permanent'
*/
permanentDestroy.url = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { noteId: args }
    }

    if (Array.isArray(args)) {
        args = {
            noteId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        noteId: args.noteId,
    }

    return permanentDestroy.definition.url
            .replace('{noteId}', parsedArgs.noteId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NoteController::permanentDestroy
* @see app/Http/Controllers/Api/NoteController.php:508
* @route '/api/notes/{noteId}/permanent'
*/
permanentDestroy.delete = (args: { noteId: string | number } | [noteId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: permanentDestroy.url(args, options),
    method: 'delete',
})

const NoteController = { index, show, store, deleted, update, destroy, restore, permanentDestroy }

export default NoteController