import Api from './Api'
import Settings from './Settings'
import Web from './Web'
import SpotifyController from './SpotifyController'

const Controllers = {
    Api: Object.assign(Api, Api),
    Settings: Object.assign(Settings, Settings),
    Web: Object.assign(Web, Web),
    SpotifyController: Object.assign(SpotifyController, SpotifyController),
}

export default Controllers