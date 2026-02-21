import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SpotifyController::__invoke
* @see app/Http/Controllers/SpotifyController.php:11
* @route '/spotify'
*/
const SpotifyController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SpotifyController.url(options),
    method: 'get',
})

SpotifyController.definition = {
    methods: ["get","head"],
    url: '/spotify',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SpotifyController::__invoke
* @see app/Http/Controllers/SpotifyController.php:11
* @route '/spotify'
*/
SpotifyController.url = (options?: RouteQueryOptions) => {
    return SpotifyController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SpotifyController::__invoke
* @see app/Http/Controllers/SpotifyController.php:11
* @route '/spotify'
*/
SpotifyController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SpotifyController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SpotifyController::__invoke
* @see app/Http/Controllers/SpotifyController.php:11
* @route '/spotify'
*/
SpotifyController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SpotifyController.url(options),
    method: 'head',
})

export default SpotifyController