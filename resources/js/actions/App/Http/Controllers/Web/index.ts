import DashboardController from './DashboardController'
import NoteController from './NoteController'
import TagController from './TagController'
import EventController from './EventController'

const Web = {
    DashboardController: Object.assign(DashboardController, DashboardController),
    NoteController: Object.assign(NoteController, NoteController),
    TagController: Object.assign(TagController, TagController),
    EventController: Object.assign(EventController, EventController),
}

export default Web