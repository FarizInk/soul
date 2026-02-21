import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\TagController::index
* @see app/Http/Controllers/Api/TagController.php:13
* @route '/api/tags'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/tags',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\TagController::index
* @see app/Http/Controllers/Api/TagController.php:13
* @route '/api/tags'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\TagController::index
* @see app/Http/Controllers/Api/TagController.php:13
* @route '/api/tags'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\TagController::index
* @see app/Http/Controllers/Api/TagController.php:13
* @route '/api/tags'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\TagController::store
* @see app/Http/Controllers/Api/TagController.php:20
* @route '/api/tags'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/tags',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\TagController::store
* @see app/Http/Controllers/Api/TagController.php:20
* @route '/api/tags'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\TagController::store
* @see app/Http/Controllers/Api/TagController.php:20
* @route '/api/tags'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\TagController::show
* @see app/Http/Controllers/Api/TagController.php:38
* @route '/api/tags/{tag}'
*/
export const show = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/tags/{tag}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\TagController::show
* @see app/Http/Controllers/Api/TagController.php:38
* @route '/api/tags/{tag}'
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
* @see \App\Http\Controllers\Api\TagController::show
* @see app/Http/Controllers/Api/TagController.php:38
* @route '/api/tags/{tag}'
*/
show.get = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\TagController::show
* @see app/Http/Controllers/Api/TagController.php:38
* @route '/api/tags/{tag}'
*/
show.head = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\TagController::update
* @see app/Http/Controllers/Api/TagController.php:43
* @route '/api/tags/{tag}'
*/
export const update = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put","patch"],
    url: '/api/tags/{tag}',
} satisfies RouteDefinition<["put","patch"]>

/**
* @see \App\Http\Controllers\Api\TagController::update
* @see app/Http/Controllers/Api/TagController.php:43
* @route '/api/tags/{tag}'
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
* @see \App\Http\Controllers\Api\TagController::update
* @see app/Http/Controllers/Api/TagController.php:43
* @route '/api/tags/{tag}'
*/
update.put = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\TagController::update
* @see app/Http/Controllers/Api/TagController.php:43
* @route '/api/tags/{tag}'
*/
update.patch = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Api\TagController::destroy
* @see app/Http/Controllers/Api/TagController.php:56
* @route '/api/tags/{tag}'
*/
export const destroy = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/api/tags/{tag}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\TagController::destroy
* @see app/Http/Controllers/Api/TagController.php:56
* @route '/api/tags/{tag}'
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
* @see \App\Http\Controllers\Api\TagController::destroy
* @see app/Http/Controllers/Api/TagController.php:56
* @route '/api/tags/{tag}'
*/
destroy.delete = (args: { tag: string | number | { tag: string | number } } | [tag: string | number | { tag: string | number } ] | string | number | { tag: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

const tags = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default tags