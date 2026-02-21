import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Web\NoteController::index
* @see app/Http/Controllers/Web/NoteController.php:14
* @route '/notes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/notes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\NoteController::index
* @see app/Http/Controllers/Web/NoteController.php:14
* @route '/notes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\NoteController::index
* @see app/Http/Controllers/Web/NoteController.php:14
* @route '/notes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\NoteController::index
* @see app/Http/Controllers/Web/NoteController.php:14
* @route '/notes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\NoteController::store
* @see app/Http/Controllers/Web/NoteController.php:49
* @route '/notes'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/notes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\NoteController::store
* @see app/Http/Controllers/Web/NoteController.php:49
* @route '/notes'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\NoteController::store
* @see app/Http/Controllers/Web/NoteController.php:49
* @route '/notes'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\NoteController::create
* @see app/Http/Controllers/Web/NoteController.php:44
* @route '/notes/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/notes/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\NoteController::create
* @see app/Http/Controllers/Web/NoteController.php:44
* @route '/notes/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\NoteController::create
* @see app/Http/Controllers/Web/NoteController.php:44
* @route '/notes/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\NoteController::create
* @see app/Http/Controllers/Web/NoteController.php:44
* @route '/notes/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\NoteController::show
* @see app/Http/Controllers/Web/NoteController.php:90
* @route '/notes/{note}'
*/
export const show = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/notes/{note}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\NoteController::show
* @see app/Http/Controllers/Web/NoteController.php:90
* @route '/notes/{note}'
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
* @see \App\Http\Controllers\Web\NoteController::show
* @see app/Http/Controllers/Web/NoteController.php:90
* @route '/notes/{note}'
*/
show.get = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\NoteController::show
* @see app/Http/Controllers/Web/NoteController.php:90
* @route '/notes/{note}'
*/
show.head = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\NoteController::update
* @see app/Http/Controllers/Web/NoteController.php:108
* @route '/notes/{note}'
*/
export const update = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/notes/{note}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Web\NoteController::update
* @see app/Http/Controllers/Web/NoteController.php:108
* @route '/notes/{note}'
*/
update.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\NoteController::update
* @see app/Http/Controllers/Web/NoteController.php:108
* @route '/notes/{note}'
*/
update.put = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Web\NoteController::destroy
* @see app/Http/Controllers/Web/NoteController.php:148
* @route '/notes/{note}'
*/
export const destroy = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/notes/{note}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Web\NoteController::destroy
* @see app/Http/Controllers/Web/NoteController.php:148
* @route '/notes/{note}'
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
* @see \App\Http\Controllers\Web\NoteController::destroy
* @see app/Http/Controllers/Web/NoteController.php:148
* @route '/notes/{note}'
*/
destroy.delete = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Web\NoteController::edit
* @see app/Http/Controllers/Web/NoteController.php:99
* @route '/notes/{note}/edit'
*/
export const edit = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/notes/{note}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\NoteController::edit
* @see app/Http/Controllers/Web/NoteController.php:99
* @route '/notes/{note}/edit'
*/
edit.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return edit.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\NoteController::edit
* @see app/Http/Controllers/Web/NoteController.php:99
* @route '/notes/{note}/edit'
*/
edit.get = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\NoteController::edit
* @see app/Http/Controllers/Web/NoteController.php:99
* @route '/notes/{note}/edit'
*/
edit.head = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

const notes = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    create: Object.assign(create, create),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
    edit: Object.assign(edit, edit),
}

export default notes