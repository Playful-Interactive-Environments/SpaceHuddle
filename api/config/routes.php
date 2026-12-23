<?php

// Define app routes

use App\Action\Answer\AnswerCreateAction;
use App\Action\Answer\AnswerDeleteAction;
use App\Action\Answer\AnswerReadAllAction;
use App\Action\Answer\AnswerReadSingleAction;
use App\Action\Answer\AnswerUpdateAction;
use App\Action\Category\CategoryCloneAction;
use App\Action\Category\CategoryCreateAction;
use App\Action\Category\CategoryDeleteAction;
use App\Action\Category\CategoryIdeaAddAction;
use App\Action\Category\CategoryIdeaDeleteAction;
use App\Action\Category\CategoryIdeaReadAction;
use App\Action\Category\CategoryReadAllAction;
use App\Action\Category\CategoryReadSingleAction;
use App\Action\Category\CategoryUpdateAction;
use App\Action\Chat\ChatCreateAction;
use App\Action\Chat\ChatDeleteAction;
use App\Action\Chat\ChatReadAllAction;
use App\Action\Chat\ChatReadSingleAction;
use App\Action\Chat\ChatRoomReadAction;
use App\Action\Chat\ChatUpdateAction;
use App\Action\Choice\ChoiceCreateAction;
use App\Action\Choice\ChoiceDeleteAction;
use App\Action\Choice\ChoiceReadAllAction;
use App\Action\Choice\ChoiceReadSingleAction;
use App\Action\Choice\ChoiceTaskReadAllAction;
use App\Action\Choice\ChoiceUpdateAction;
use App\Action\Folder\FolderCreateAction;
use App\Action\Folder\FolderDeleteAction;
use App\Action\Folder\FolderReadAllAction;
use App\Action\Folder\FolderReadSingleAction;
use App\Action\Folder\FolderUpdateAction;
use App\Action\Hierarchy\HiearchyCloneAction;
use App\Action\Hierarchy\HierarchyCreateAction;
use App\Action\Hierarchy\HierarchyDeleteAction;
use App\Action\Hierarchy\HierarchyReadAllAction;
use App\Action\Hierarchy\HierarchyReadSingleAction;
use App\Action\Hierarchy\HierarchyUpdateAction;
use App\Action\Home\HomeAction;
use App\Action\Idea\IdeaCloneAction;
use App\Action\Idea\IdeaCreateAction;
use App\Action\Idea\IdeaDeleteAction;
use App\Action\Idea\IdeaReadAllAction;
use App\Action\Idea\IdeaReadSingleAction;
use App\Action\Idea\IdeaUpdateAction;
use App\Action\IdeaTag\IdeaTagCreateAction;
use App\Action\IdeaTag\IdeaTagDeleteAction;
use App\Action\IdeaTag\IdeaTagReadAllAction;
use App\Action\IdeaTag\IdeaTagReadSingleAction;
use App\Action\IdeaTag\IdeaTagUpdateAction;
use App\Action\Level\LevelCreateAction;
use App\Action\Level\LevelDeleteAction;
use App\Action\Level\LevelReadAllAction;
use App\Action\Level\LevelReadSingleAction;
use App\Action\Level\LevelUpdateAction;
use App\Action\LevelResult\LevelResultReadAllAction;
use App\Action\LevelResult\LevelResultTaskReadAllAction;
use App\Action\LevelResult\LevelResultTaskUpdateAction;
use App\Action\LevelResult\LevelResultUpdateAction;
use App\Action\LevelTrace\LevelTraceCreateAction;
use App\Action\LevelTrace\LevelTraceReadAllAction;
use App\Action\LevelTrace\LevelTraceReadAllFinalAction;
use App\Action\LevelTrace\LevelTraceReadLastAction;
use App\Action\LevelTrace\LevelTraceUpdateAction;
use App\Action\Media\MediaAnswerCreateAction;
use App\Action\Media\MediaAnswerReadAction;
use App\Action\Media\MediaDeleteAction;
use App\Action\Media\MediaIdeaCreateAction;
use App\Action\Media\MediaIdeaReadAllAction;
use App\Action\Media\MediaParticipantCreateAction;
use App\Action\Media\MediaParticipantReadAction;
use App\Action\Media\MediaQuestionCreateAction;
use App\Action\Media\MediaQuestionReadAction;
use App\Action\Media\MediaReadSingleAction;
use App\Action\Media\MediaUpdateAction;
use App\Action\Module\ModuleCreateAction;
use App\Action\Module\ModuleDeleteAction;
use App\Action\Module\ModuleReadAllAction;
use App\Action\Module\ModuleReadSingleAction;
use App\Action\Module\ModuleUpdateAction;
use App\Action\Module\UsedModuleNamesReadAction;
use App\Action\OpenApi\Version1DocAction;
use App\Action\Participant\ParticipantConnectAction;
use App\Action\Participant\ParticipantDeleteAction;
use App\Action\Participant\ParticipantReadTaskAction;
use App\Action\Participant\ParticipantReadTopicAction;
use App\Action\Participant\ParticipantReconnectAction;
use App\Action\Participant\ParticipantUpdateAction;
use App\Action\Sync\SyncReadAction;
use App\Action\PreflightAction;
use App\Action\Question\QuestionCreateAction;
use App\Action\Question\QuestionDeleteAction;
use App\Action\Question\QuestionReadAllAction;
use App\Action\Question\QuestionReadSingleAction;
use App\Action\Question\QuestionUpdateAction;
use App\Action\Room\RoomCreateAction;
use App\Action\Room\RoomDeleteAction;
use App\Action\Room\RoomReadAllAction;
use App\Action\Room\RoomReadSingleAction;
use App\Action\Room\RoomUpdateAction;
use App\Action\RoomMember\RoomMemberCreateAction;
use App\Action\RoomMember\RoomMemberCreateOwnAction;
use App\Action\RoomMember\RoomMemberDeleteAction;
use App\Action\RoomMember\RoomMemberDeleteOwnAction;
use App\Action\RoomMember\RoomMemberReadAllAction;
use App\Action\RoomMember\RoomMemberUpdateAction;
use App\Action\Selection\SelectionIdeaAddAction;
use App\Action\Selection\SelectionIdeaDeleteAction;
use App\Action\Selection\SelectionIdeaReadAction;
use App\Action\Session\PublicScreenReadAction;
use App\Action\Session\PublicScreenUpdateAction;
use App\Action\Session\SessionCloneAction;
use App\Action\Session\SessionCreateAction;
use App\Action\Session\SessionCreateFromTemplateAction;
use App\Action\Session\SessionDeleteAction;
use App\Action\Session\SessionExportAction;
use App\Action\Session\SessionParticipantReadAction;
use App\Action\Session\SessionReadAllAction;
use App\Action\Session\SessionReadInfosAction;
use App\Action\Session\SessionReadSingleAction;
use App\Action\Session\SessionTagReadAction;
use App\Action\Session\SessionTemplateReadAction;
use App\Action\Session\SessionUpdateAction;
use App\Action\SessionRole\SessionRoleCreateAction;
use App\Action\SessionRole\SessionRoleDeleteAction;
use App\Action\SessionRole\SessionRoleDeleteOwnAction;
use App\Action\SessionRole\SessionRoleReadAllAction;
use App\Action\SessionRole\SessionRoleReadSingleAction;
use App\Action\SessionRole\SessionRoleUpdateAction;
use App\Action\Task\TaskCloneAction;
use App\Action\Task\TaskCreateAction;
use App\Action\Task\TaskDeleteAction;
use App\Action\Task\TaskModeratorDataDeleteAction;
use App\Action\Task\TaskReadAllAction;
use App\Action\Task\TaskReadDependentAction;
use App\Action\Task\TaskReadSingleAction;
use App\Action\Task\TaskUpdateAction;
use App\Action\TaskState\TaskStateReadAllAction;
use App\Action\TaskState\TaskStateReadAllFromSessionAction;
use App\Action\TaskState\TaskStateReadAllFromTopicAction;
use App\Action\TaskState\TaskStateUpdateAction;
use App\Action\TaskState\TaskStateWinnerReadAllAction;
use App\Action\TaskState\TaskStateWinnerUpdateAction;
use App\Action\TaskTrace\TaskTraceCreateAction;
use App\Action\TaskTrace\TaskTraceRunReadAllAction;
use App\Action\TaskTrace\TaskTraceStepReadAllAction;
use App\Action\TaskTrace\TaskTraceStepReadFinalAction;
use App\Action\TaskTrace\TaskTraceUpdateAction;
use App\Action\Topic\TopicCloneAction;
use App\Action\Topic\TopicCreateAction;
use App\Action\Topic\TopicDeleteAction;
use App\Action\Topic\TopicExportAction;
use App\Action\Topic\TopicReadAllAction;
use App\Action\Topic\TopicReadSingleAction;
use App\Action\Topic\TopicUpdateAction;
use App\Action\Tutorial\TutorialCreateAction;
use App\Action\Tutorial\TutorialReadAllAction;
use App\Action\User\SessionFilterReadAction;
use App\Action\User\SessionFilterUpdateAction;
use App\Action\User\UserChangeLanguageAction;
use App\Action\User\UserChangePasswordAction;
use App\Action\User\UserConfirmAction;
use App\Action\User\UserConfirmInvitationAction;
use App\Action\User\UserConfirmOtherAction;
use App\Action\User\UserDeleteAction;
use App\Action\User\UserForgetPasswordAction;
use App\Action\User\UserLoginAction;
use App\Action\User\UserReadAllAction;
use App\Action\User\UserRegisterAction;
use App\Action\User\UserResetPasswordAction;
use App\Action\User\UserSendConfirmAction;
use App\Action\View\ViewReadAllAction;
use App\Action\View\ViewReadSessionAction;
use App\Action\View\ViewReadSingleAction;
use App\Action\View\ViewReadTaskInputAction;
use App\Action\Vote\VoteCreateAction;
use App\Action\Vote\VoteDeleteAction;
use App\Action\Vote\VoteReadAllAction;
use App\Action\Vote\VoteReadSingleAction;
use App\Action\Vote\VoteResultDetailReadAction;
use App\Action\Vote\VoteResultParameterReadAction;
use App\Action\Vote\VoteResultReadAction;
use App\Action\Vote\VoteUpdateAction;
use App\Middleware\JwtAuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $generateOptions = function () use ($app) {
        $routes = $app->getRouteCollector()->getRoutes();
        $optionPatterns = [];
        foreach ($routes as $route) {
            $pattern = $route->getPattern();
            if (!in_array($pattern, $optionPatterns)) {
                array_push($optionPatterns, $pattern);
            }
        }

        foreach ($optionPatterns as $pattern) {
            $app->options($pattern, PreflightAction::class);
        }
    };

    // Redirect to Swagger documentation
    $app->get("/", HomeAction::class)->setName("home");

    // Swagger API documentation
    $app->get("/docs/v1", Version1DocAction::class)->setName("docs");

    $app->group(
        "/user",
        function (RouteCollectorProxy $app) {
            $app->post("/login[/]", UserLoginAction::class);
            $app->post("/register[/]", UserRegisterAction::class);
            $app->put("/forget-password[/]", UserForgetPasswordAction::class);
            $app->put("/reset/{email}[/]", UserResetPasswordAction::class);
            $app->put("/send-confirm/{email}[/]", UserSendConfirmAction::class);
            $app->put("/confirm/{token}[/]", UserConfirmAction::class);
            $app->put("/invitation/{token}[/]", UserConfirmInvitationAction::class);
        }
    );

    // change feed for the synchronisation of the frontends
    $app->get("/sync[/]", SyncReadAction::class)->add(JwtAuthMiddleware::class);

    $app->group(
        "/participant",
        function (RouteCollectorProxy $app) {
            $app->post("/connect[/]", ParticipantConnectAction::class);
            $app->get("/reconnect/{browserKey}[/]", ParticipantReconnectAction::class);
        }
    );

    // Password protected area
    $app->group(
        "/users",
        function (RouteCollectorProxy $app) {
            $app->get("[/]", UserReadAllAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/user",
        function (RouteCollectorProxy $app) {
            $app->put("/{id}/confirm[/]", UserConfirmOtherAction::class);
            $app->put("/language/{language}[/]", UserChangeLanguageAction::class);
            $app->get("/session_filter[/]", SessionFilterReadAction::class);
            $app->put("/session_filter[/]", SessionFilterUpdateAction::class);
            $app->put("[/]", UserChangePasswordAction::class);
            $app->delete("[/]", UserDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/participant",
        function (RouteCollectorProxy $app) {
            $app->post("/{participantId}/media[/]", MediaParticipantCreateAction::class);
            $app->get("/{participantId}/media[/]", MediaParticipantReadAction::class);

            $app->get("/tasks[/]", ParticipantReadTaskAction::class);
            $app->get("/topics[/]", ParticipantReadTopicAction::class);
            $app->put("[/]", ParticipantUpdateAction::class);
            $app->delete("[/]", ParticipantDeleteAction::class);
            $app->delete("/{id}[/]", ParticipantDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/session_infos",
        function (RouteCollectorProxy $app) {
            $app->post("[/]", SessionReadInfosAction::class);
        }
    );

    $app->group(
        "/sessions",
        function (RouteCollectorProxy $app) {
            $app->get("/templates[/]", SessionTemplateReadAction::class);
            $app->get("/tags[/]", SessionTagReadAction::class);
            $app->get("[/]", SessionReadAllAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/session",
        function (RouteCollectorProxy $app) {
            $app->get("/{sessionId}/public_screen[/]", PublicScreenReadAction::class);
            $app->get("/{id}[/]", SessionReadSingleAction::class);
        }
    );

    $app->group(
        "/session",
        function (RouteCollectorProxy $app) {
            $app->put("/{sessionId}/public_screen/{taskId}[/]", PublicScreenUpdateAction::class);
            // $app->get("/{sessionId}/public_screen[/]", PublicScreenReadAction::class);

            $app->post("/{sessionId}/topic[/]", TopicCreateAction::class);
            $app->get("/{sessionId}/topics[/]", TopicReadAllAction::class);

            $app->post("/{sessionId}/room[/]", RoomCreateAction::class);
            $app->get("/{sessionId}/rooms[/]", RoomReadAllAction::class);

            $app->post("/{sessionId}/chat[/]", ChatCreateAction::class);
            $app->get("/{sessionId}/chats[/]", ChatReadAllAction::class);

            $app->get("/{sessionId}/state[/]", TaskStateReadAllFromSessionAction::class);

            $app->post("/{id}/clone[/]", SessionCloneAction::class);

            $app->post("/{sessionId}/authorized_user[/]", SessionRoleCreateAction::class);
            $app->put("/{sessionId}/authorized_user[/]", SessionRoleUpdateAction::class);
            $app->delete("/{sessionId}/authorized_user/{username}[/]", SessionRoleDeleteAction::class);
            $app->get("/{sessionId}/own_user_role[/]", SessionRoleReadSingleAction::class);
            $app->get("/{sessionId}/authorized_users[/]", SessionRoleReadAllAction::class);
            $app->delete("/{sessionId}/own_user_role[/]", SessionRoleDeleteOwnAction::class);

            $app->get("/{sessionId}/participants[/]", SessionParticipantReadAction::class);
            $app->get("/{sessionId}/views[/]", ViewReadSessionAction::class);

            $app->post("/{templateId}/template[/]", SessionCreateFromTemplateAction::class);

            $app->post("[/]", SessionCreateAction::class);
            // $app->get("/{id}[/]", SessionReadSingleAction::class);
            $app->put("[/]", SessionUpdateAction::class);
            $app->delete("/{id}[/]", SessionDeleteAction::class);

            $app->get("/{id}/export/{exportType}[/]", SessionExportAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/topic",
        function (RouteCollectorProxy $app) {
            $app->get("/{topicId}/views[/]", ViewReadAllAction::class);
            $app->get("/{topicId}/tasks[/]", TaskReadAllAction::class);
        }
    );

    $app->group(
        "/topic",
        function (RouteCollectorProxy $app) {
            // $app->get("/{topicId}/views[/]", ViewReadAllAction::class);

            $app->post("/{topicId}/task[/]", TaskCreateAction::class);
            // $app->get("/{topicId}/tasks[/]", TaskReadAllAction::class);

            $app->get("/{topicId}/state[/]", TaskStateReadAllFromTopicAction::class);

            $app->post("/{id}/clone[/]", TopicCloneAction::class);

            $app->get("/{id}[/]", TopicReadSingleAction::class);
            $app->put("[/]", TopicUpdateAction::class);
            $app->delete("/{id}[/]", TopicDeleteAction::class);

            $app->get("/{id}/export/{exportType}[/]", TopicExportAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/task",
        function (RouteCollectorProxy $app) {
            $app->get("/{taskId}/ideas[/]", IdeaReadAllAction::class);
            $app->get("/{taskId}/categories[/]", CategoryReadAllAction::class);
            $app->get("/{taskId}/hierarchies/{parentHierarchyId}[/]", HierarchyReadAllAction::class);
            $app->get("/{taskId}/vote_result/detail[/]", VoteResultDetailReadAction::class);
            $app->get("/{taskId}/vote_result[/]", VoteResultReadAction::class);
            $app->get("/{taskId}/vote_result_parameter/{parameter}[/]", VoteResultParameterReadAction::class);
            $app->get("/{id}[/]", TaskReadSingleAction::class);
            $app->get("/{taskId}/input[/]", ViewReadTaskInputAction::class);
        }
    );

    $app->group(
        "/task",
        function (RouteCollectorProxy $app) {
            $app->get("/{taskId}/modules[/]", ModuleReadAllAction::class);
            $app->post("/{taskId}/module[/]", ModuleCreateAction::class);

            $app->post("/{taskId}/idea[/]", IdeaCreateAction::class);

            $app->post("/{taskId}/category[/]", CategoryCreateAction::class);

            $app->get("/{taskId}/hierarchies[/]", HierarchyReadAllAction::class);
            $app->post("/{taskId}/hierarchy[/]", HierarchyCreateAction::class);

            $app->get("/{taskId}/votes[/]", VoteReadAllAction::class);
            $app->post("/{taskId}/vote[/]", VoteCreateAction::class);

            $app->get("/{taskId}/levels[/]", LevelReadAllAction::class);
            $app->post("/{taskId}/level[/]", LevelCreateAction::class);

            $app->get("/{taskId}/questions[/]", QuestionReadAllAction::class);
            $app->post("/{taskId}/question[/]", QuestionCreateAction::class);

            $app->get("/{taskId}/state[/]", TaskStateReadAllAction::class);
            $app->put("/{taskId}/state[/]", TaskStateUpdateAction::class);
            $app->get("/{taskId}/winners[/]", TaskStateWinnerReadAllAction::class);
            $app->put("/{taskId}/winner[/]", TaskStateWinnerUpdateAction::class);
            $app->delete("/{taskId}/moderator_data[/]", TaskModeratorDataDeleteAction::class);

            $app->get("/{taskId}/choices[/]", ChoiceTaskReadAllAction::class);
            $app->get("/{taskId}/level_results[/]", LevelResultTaskReadAllAction::class);
            $app->put("/{taskId}/level_result[/]", LevelResultTaskUpdateAction::class);

            $app->get("/{taskId}/trace/runs[/]", TaskTraceRunReadAllAction::class);
            $app->get("/{taskId}/trace/steps/final[/]", TaskTraceStepReadFinalAction::class);
            $app->get("/{taskId}/trace/steps[/]", TaskTraceStepReadAllAction::class);
            $app->post("/{taskId}/trace[/]", TaskTraceCreateAction::class);
            $app->put("/{taskId}/trace[/]", TaskTraceUpdateAction::class);

            $app->post("/{id}/clone[/]", TaskCloneAction::class);

            // $app->get("/{id}[/]", TaskReadSingleAction::class);
            $app->get("/{id}/dependent[/]", TaskReadDependentAction::class);
            $app->put("[/]", TaskUpdateAction::class);
            $app->delete("/{id}[/]", TaskDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/module",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", ModuleReadSingleAction::class);
            $app->put("[/]", ModuleUpdateAction::class);
            $app->delete("/{id}[/]", ModuleDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/level",
        function (RouteCollectorProxy $app) {
            $app->get("/{levelId}/result[/]", LevelResultReadAllAction::class);
            $app->put("/{levelId}/result[/]", LevelResultUpdateAction::class);

            $app->get("/{levelId}/trace/final[/]", LevelTraceReadAllFinalAction::class);
            $app->get("/{levelId}/trace/last[/]", LevelTraceReadLastAction::class);
            $app->get("/{levelId}/trace[/]", LevelTraceReadAllAction::class);
            $app->put("/{levelId}/trace[/]", LevelTraceUpdateAction::class);
            $app->post("/{levelId}/trace[/]", LevelTraceCreateAction::class);

            $app->get("/{id}[/]", LevelReadSingleAction::class);
            $app->put("[/]", LevelUpdateAction::class);
            $app->delete("/{id}[/]", LevelDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/question",
        function (RouteCollectorProxy $app) {
            $app->get("/{questionId}/answers[/]", AnswerReadAllAction::class);
            $app->post("/{questionId}/answer[/]", AnswerCreateAction::class);

            $app->get("/{questionId}/choices[/]", ChoiceReadAllAction::class);
            $app->post("/{questionId}/choice[/]", ChoiceCreateAction::class);

            $app->post("/{questionId}/media[/]", MediaQuestionCreateAction::class);
            $app->get("/{questionId}/media[/]", MediaQuestionReadAction::class);

            $app->get("/{id}[/]", QuestionReadSingleAction::class);
            $app->put("[/]", QuestionUpdateAction::class);
            $app->delete("/{id}[/]", QuestionDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/answer",
        function (RouteCollectorProxy $app) {
            $app->post("/{answerId}/media[/]", MediaAnswerCreateAction::class);
            $app->get("/{answerId}/media[/]", MediaAnswerReadAction::class);

            $app->get("/{id}[/]", AnswerReadSingleAction::class);
            $app->put("[/]", AnswerUpdateAction::class);
            $app->delete("/{id}[/]", AnswerDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/choice",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", ChoiceReadSingleAction::class);
            $app->put("[/]", ChoiceUpdateAction::class);
            $app->delete("/{id}[/]", ChoiceDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/idea_tag",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", IdeaTagReadSingleAction::class);
            $app->put("[/]", IdeaTagUpdateAction::class);
            $app->delete("/{id}[/]", IdeaTagDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/module_names",
        function (RouteCollectorProxy $app) {
            $app->get("/{taskType}[/]", UsedModuleNamesReadAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/idea",
        function (RouteCollectorProxy $app) {
            $app->get("/{ideaId}/media[/]", MediaIdeaReadAllAction::class);
            $app->get("/{ideaId}/tags[/]", IdeaTagReadAllAction::class);
        }
    );

    $app->group(
        "/idea",
        function (RouteCollectorProxy $app) {
            $app->post("/{id}/clone[/]", IdeaCloneAction::class);
            $app->post("/{ideaId}/media[/]", MediaIdeaCreateAction::class);

            $app->post("/{ideaId}/tag[/]", IdeaTagCreateAction::class);

            $app->get("/{id}[/]", IdeaReadSingleAction::class);
            $app->put("[/]", IdeaUpdateAction::class);
            $app->delete("/{id}[/]", IdeaDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/category",
        function (RouteCollectorProxy $app) {
            $app->get("/{categoryId}/ideas[/]", CategoryIdeaReadAction::class);
            $app->post("/{categoryId}/ideas[/]", CategoryIdeaAddAction::class);
            $app->delete("/{categoryId}/ideas[/]", CategoryIdeaDeleteAction::class);

            $app->post("/{id}/clone[/]", CategoryCloneAction::class);

            $app->get("/{id}[/]", CategoryReadSingleAction::class);
            $app->put("[/]", CategoryUpdateAction::class);
            $app->delete("/{id}[/]", CategoryDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/hierarchy",
        function (RouteCollectorProxy $app) {
            $app->post("/{id}/clone[/]", HiearchyCloneAction::class);

            $app->get("/{id}[/]", HierarchyReadSingleAction::class);
            $app->put("[/]", HierarchyUpdateAction::class);
            $app->delete("/{id}[/]", HierarchyDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/selection",
        function (RouteCollectorProxy $app) {
            $app->get("/{taskId}/ideas[/]", SelectionIdeaReadAction::class);
        }
    );

    $app->group(
        "/selection",
        function (RouteCollectorProxy $app) {
            $app->post("/{taskId}/ideas[/]", SelectionIdeaAddAction::class);
            $app->delete("/{taskId}/ideas[/]", SelectionIdeaDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/view",
        function (RouteCollectorProxy $app) {
            $app->get("/{type}/{typeId}[/]", ViewReadSingleAction::class);
        }
    );

    $app->group(
        "/vote",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", VoteReadSingleAction::class);
            $app->put("[/]", VoteUpdateAction::class);
            $app->delete("/{id}[/]", VoteDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/room",
        function (RouteCollectorProxy $app) {
            $app->get("/{roomId}/members[/]", RoomMemberReadAllAction::class);
            $app->put("/{roomId}/members[/]", RoomMemberUpdateAction::class);
            $app->post("/{roomId}/members[/]", RoomMemberCreateAction::class);
            $app->delete("/{roomId}/members[/]", RoomMemberDeleteAction::class);
            $app->post("/{roomId}/authorized_participant[/]", RoomMemberCreateOwnAction::class);
            $app->delete("/{roomId}/authorized_participant[/]", RoomMemberDeleteOwnAction::class);
            $app->get("/{roomId}/chats[/]", ChatRoomReadAction::class);

            $app->get("/{id}[/]", RoomReadSingleAction::class);
            $app->put("[/]", RoomUpdateAction::class);
            $app->delete("/{id}[/]", RoomDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/chat",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", ChatReadSingleAction::class);
            $app->put("[/]", ChatUpdateAction::class);
            $app->delete("/{id}[/]", ChatDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/parent",
        function (RouteCollectorProxy $app) {
            $app->get("/{parentId}/folders[/]", FolderReadAllAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/folder",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", FolderReadSingleAction::class);
            $app->post("[/]", FolderCreateAction::class);
            $app->put("[/]", FolderUpdateAction::class);
            $app->delete("/{id}[/]", FolderDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/folders",
        function (RouteCollectorProxy $app) {
            $app->get("[/]", FolderReadAllAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/media",
        function (RouteCollectorProxy $app) {
            $app->get("/{id}[/]", MediaReadSingleAction::class);
            $app->put("[/]", MediaUpdateAction::class);
            $app->delete("/{id}[/]", MediaDeleteAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/tutorial_steps",
        function (RouteCollectorProxy $app) {
            $app->get("[/]", TutorialReadAllAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $app->group(
        "/tutorial_step",
        function (RouteCollectorProxy $app) {
            $app->post("[/]", TutorialCreateAction::class);
        }
    )->add(JwtAuthMiddleware::class);

    $generateOptions();
};
