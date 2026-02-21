import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\FileController::indexForNote
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
export const indexForNote = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexForNote.url(args, options),
    method: 'get',
})

indexForNote.definition = {
    methods: ["get","head"],
    url: '/api/notes/{note}/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\FileController::indexForNote
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
indexForNote.url = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return indexForNote.definition.url
            .replace('{note}', parsedArgs.note.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\FileController::indexForNote
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
indexForNote.get = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexForNote.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\FileController::indexForNote
* @see app/Http/Controllers/Api/FileController.php:243
* @route '/api/notes/{note}/files'
*/
indexForNote.head = (args: { note: string | number | { id: string | number } } | [note: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexForNote.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\FileController::upload
* @see app/Http/Controllers/Api/FileController.php:26
* @route '/api/files/upload'
*/
export const upload = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

upload.definition = {
    methods: ["post"],
    url: '/api/files/upload',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\FileController::upload
* @see app/Http/Controllers/Api/FileController.php:26
* @route '/api/files/upload'
*/
upload.url = (options?: RouteQueryOptions) => {
    return upload.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\FileController::upload
* @see app/Http/Controllers/Api/FileController.php:26
* @route '/api/files/upload'
*/
upload.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\FileController::show
* @see app/Http/Controllers/Api/FileController.php:214
* @route '/api/files/{file}'
*/
export const show = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/files/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\FileController::show
* @see app/Http/Controllers/Api/FileController.php:214
* @route '/api/files/{file}'
*/
show.url = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { file: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { file: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            file: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        file: typeof args.file === 'object'
        ? args.file.id
        : args.file,
    }

    return show.definition.url
            .replace('{file}', parsedArgs.file.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\FileController::show
* @see app/Http/Controllers/Api/FileController.php:214
* @route '/api/files/{file}'
*/
show.get = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\FileController::show
* @see app/Http/Controllers/Api/FileController.php:214
* @route '/api/files/{file}'
*/
show.head = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\FileController::destroy
* @see app/Http/Controllers/Api/FileController.php:179
* @route '/api/files/{file}'
*/
export const destroy = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/api/files/{file}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\FileController::destroy
* @see app/Http/Controllers/Api/FileController.php:179
* @route '/api/files/{file}'
*/
destroy.url = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { file: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { file: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            file: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        file: typeof args.file === 'object'
        ? args.file.id
        : args.file,
    }

    return destroy.definition.url
            .replace('{file}', parsedArgs.file.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\FileController::destroy
* @see app/Http/Controllers/Api/FileController.php:179
* @route '/api/files/{file}'
*/
destroy.delete = (args: { file: string | number | { id: string | number } } | [file: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

const FileController = { indexForNote, upload, show, destroy }

export default FileController