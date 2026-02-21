import HealthController from './HealthController'
import AuthController from './AuthController'
import SpotifyController from './SpotifyController'
import NoteController from './NoteController'
import FileController from './FileController'
import TagController from './TagController'
import EventController from './EventController'

const Api = {
    HealthController: Object.assign(HealthController, HealthController),
    AuthController: Object.assign(AuthController, AuthController),
    SpotifyController: Object.assign(SpotifyController, SpotifyController),
    NoteController: Object.assign(NoteController, NoteController),
    FileController: Object.assign(FileController, FileController),
    TagController: Object.assign(TagController, TagController),
    EventController: Object.assign(EventController, EventController),
}

export default Api