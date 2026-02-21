import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Web\TagController::index
* @see app/Http/Controllers/Web/TagController.php:13
* @route '/tags'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/tags',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\TagController::index
* @see app/Http/Controllers/Web/TagController.php:13
* @route '/tags'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::index
* @see app/Http/Controllers/Web/TagController.php:13
* @route '/tags'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\TagController::index
* @see app/Http/Controllers/Web/TagController.php:13
* @route '/tags'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\TagController::store
* @see app/Http/Controllers/Web/TagController.php:30
* @route '/tags'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/tags',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\TagController::store
* @see app/Http/Controllers/Web/TagController.php:30
* @route '/tags'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::store
* @see app/Http/Controllers/Web/TagController.php:30
* @route '/tags'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\TagController::create
* @see app/Http/Controllers/Web/TagController.php:25
* @route '/tags/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/tags/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\TagController::create
* @see app/Http/Controllers/Web/TagController.php:25
* @route '/tags/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::create
* @see app/Http/Controllers/Web/TagController.php:25
* @route '/tags/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\TagController::create
* @see app/Http/Controllers/Web/TagController.php:25
* @route '/tags/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\TagController::show
* @see app/Http/Controllers/Web/TagController.php:48
* @route '/tags/{tag}'
*/
export const show = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/tags/{tag}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\TagController::show
* @see app/Http/Controllers/Web/TagController.php:48
* @route '/tags/{tag}'
*/
show.url = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tag: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'tag' in args) {
        args = { tag: args.tag }
    }

    if (Array.isArray(args)) {
        args = {
            tag: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tag: typeof args.tag === 'object'
        ? args.tag.tag
        : args.tag,
    }

    return show.definition.url
            .replace('{tag}', parsedArgs.tag.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::show
* @see app/Http/Controllers/Web/TagController.php:48
* @route '/tags/{tag}'
*/
show.get = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\TagController::show
* @see app/Http/Controllers/Web/TagController.php:48
* @route '/tags/{tag}'
*/
show.head = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\TagController::update
* @see app/Http/Controllers/Web/TagController.php:64
* @route '/tags/{tag}'
*/
export const update = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/tags/{tag}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Web\TagController::update
* @see app/Http/Controllers/Web/TagController.php:64
* @route '/tags/{tag}'
*/
update.url = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tag: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'tag' in args) {
        args = { tag: args.tag }
    }

    if (Array.isArray(args)) {
        args = {
            tag: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tag: typeof args.tag === 'object'
        ? args.tag.tag
        : args.tag,
    }

    return update.definition.url
            .replace('{tag}', parsedArgs.tag.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::update
* @see app/Http/Controllers/Web/TagController.php:64
* @route '/tags/{tag}'
*/
update.put = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Web\TagController::destroy
* @see app/Http/Controllers/Web/TagController.php:81
* @route '/tags/{tag}'
*/
export const destroy = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/tags/{tag}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Web\TagController::destroy
* @see app/Http/Controllers/Web/TagController.php:81
* @route '/tags/{tag}'
*/
destroy.url = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tag: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'tag' in args) {
        args = { tag: args.tag }
    }

    if (Array.isArray(args)) {
        args = {
            tag: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tag: typeof args.tag === 'object'
        ? args.tag.tag
        : args.tag,
    }

    return destroy.definition.url
            .replace('{tag}', parsedArgs.tag.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::destroy
* @see app/Http/Controllers/Web/TagController.php:81
* @route '/tags/{tag}'
*/
destroy.delete = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Web\TagController::edit
* @see app/Http/Controllers/Web/TagController.php:57
* @route '/tags/{tag}/edit'
*/
export const edit = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/tags/{tag}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\TagController::edit
* @see app/Http/Controllers/Web/TagController.php:57
* @route '/tags/{tag}/edit'
*/
edit.url = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tag: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'tag' in args) {
        args = { tag: args.tag }
    }

    if (Array.isArray(args)) {
        args = {
            tag: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tag: typeof args.tag === 'object'
        ? args.tag.tag
        : args.tag,
    }

    return edit.definition.url
            .replace('{tag}', parsedArgs.tag.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\TagController::edit
* @see app/Http/Controllers/Web/TagController.php:57
* @route '/tags/{tag}/edit'
*/
edit.get = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\TagController::edit
* @see app/Http/Controllers/Web/TagController.php:57
* @route '/tags/{tag}/edit'
*/
edit.head = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

const tags = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    create: Object.assign(create, create),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
    edit: Object.assign(edit, edit),
}

export default tags