import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\FileController::index
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
export const index = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/notes/{note}/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\FileController::index
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
index.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return index.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\FileController::index
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
index.get = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\FileController::index
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
index.head = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(args, options),
    method: 'head',
})

const files = {
    index: Object.assign(index, index),
}

export default files