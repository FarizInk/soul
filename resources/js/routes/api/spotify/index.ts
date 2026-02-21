import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\SpotifyController::scopes
* @see app/Http/Controllers/Api/SpotifyController.php:45
* @route '/api/spotify/scopes'
*/
export const scopes = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scopes.url(options),
    method: 'get',
})

scopes.definition = {
    methods: ["get","head"],
    url: '/api/spotify/scopes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::scopes
* @see app/Http/Controllers/Api/SpotifyController.php:45
* @route '/api/spotify/scopes'
*/
scopes.url = (options?: RouteQueryOptions) => {
    return scopes.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::scopes
* @see app/Http/Controllers/Api/SpotifyController.php:45
* @route '/api/spotify/scopes'
*/
scopes.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scopes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::scopes
* @see app/Http/Controllers/Api/SpotifyController.php:45
* @route '/api/spotify/scopes'
*/
scopes.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: scopes.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::token
* @see app/Http/Controllers/Api/SpotifyController.php:56
* @route '/api/spotify/token'
*/
export const token = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

token.definition = {
    methods: ["get","head"],
    url: '/api/spotify/token',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::token
* @see app/Http/Controllers/Api/SpotifyController.php:56
* @route '/api/spotify/token'
*/
token.url = (options?: RouteQueryOptions) => {
    return token.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::token
* @see app/Http/Controllers/Api/SpotifyController.php:56
* @route '/api/spotify/token'
*/
token.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::token
* @see app/Http/Controllers/Api/SpotifyController.php:56
* @route '/api/spotify/token'
*/
token.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: token.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::generate
* @see app/Http/Controllers/Api/SpotifyController.php:66
* @route '/api/spotify/generate'
*/
export const generate = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate.url(options),
    method: 'post',
})

generate.definition = {
    methods: ["post"],
    url: '/api/spotify/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::generate
* @see app/Http/Controllers/Api/SpotifyController.php:66
* @route '/api/spotify/generate'
*/
generate.url = (options?: RouteQueryOptions) => {
    return generate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::generate
* @see app/Http/Controllers/Api/SpotifyController.php:66
* @route '/api/spotify/generate'
*/
generate.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::callback
* @see app/Http/Controllers/Api/SpotifyController.php:112
* @route '/api/spotify/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/api/spotify/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::callback
* @see app/Http/Controllers/Api/SpotifyController.php:112
* @route '/api/spotify/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::callback
* @see app/Http/Controllers/Api/SpotifyController.php:112
* @route '/api/spotify/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::callback
* @see app/Http/Controllers/Api/SpotifyController.php:112
* @route '/api/spotify/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::refresh
* @see app/Http/Controllers/Api/SpotifyController.php:166
* @route '/api/spotify/refresh'
*/
export const refresh = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: refresh.url(options),
    method: 'get',
})

refresh.definition = {
    methods: ["get","head"],
    url: '/api/spotify/refresh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::refresh
* @see app/Http/Controllers/Api/SpotifyController.php:166
* @route '/api/spotify/refresh'
*/
refresh.url = (options?: RouteQueryOptions) => {
    return refresh.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::refresh
* @see app/Http/Controllers/Api/SpotifyController.php:166
* @route '/api/spotify/refresh'
*/
refresh.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: refresh.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::refresh
* @see app/Http/Controllers/Api/SpotifyController.php:166
* @route '/api/spotify/refresh'
*/
refresh.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: refresh.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::profile
* @see app/Http/Controllers/Api/SpotifyController.php:201
* @route '/api/spotify/profile'
*/
export const profile = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})

profile.definition = {
    methods: ["get","head"],
    url: '/api/spotify/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SpotifyController::profile
* @see app/Http/Controllers/Api/SpotifyController.php:201
* @route '/api/spotify/profile'
*/
profile.url = (options?: RouteQueryOptions) => {
    return profile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SpotifyController::profile
* @see app/Http/Controllers/Api/SpotifyController.php:201
* @route '/api/spotify/profile'
*/
profile.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SpotifyController::profile
* @see app/Http/Controllers/Api/SpotifyController.php:201
* @route '/api/spotify/profile'
*/
profile.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profile.url(options),
    method: 'head',
})

const spotify = {
    scopes: Object.assign(scopes, scopes),
    token: Object.assign(token, token),
    generate: Object.assign(generate, generate),
    callback: Object.assign(callback, callback),
    refresh: Object.assign(refresh, refresh),
    profile: Object.assign(profile, profile),
}

export default spotify