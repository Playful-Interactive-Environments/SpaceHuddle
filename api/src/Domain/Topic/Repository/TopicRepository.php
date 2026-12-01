<?php

namespace App\Domain\Topic\Repository;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Domain\Topic\Data\ExportData;
use App\Domain\Topic\Data\TopicData;
use App\Domain\Topic\Type\ExportType;
use App\Domain\Topic\Type\ViewType;
use App\Factory\QueryFactory;
use Cake\Database\Query;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository
 */
class TopicRepository implements RepositoryInterface
{
    use RepositoryTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "topic",
            TopicData::class,
            "session_id",
            SessionRepository::class
        );
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    public function getAuthorisationRole(
        ?string $id,
        string | null $detailEntity = null
    ): ?string {
        $authorisation = $this->getAuthorisation();
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere(["id" => $id]);

        if ($authorisation->isParticipant()) {
            $query->andWhere(["is_active" => 1]);
        }

        return $this->getAuthorisationRoleFromQuery($id, $query);
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): Query
    {
        if (count($sortConditions) == 0) {
            $sortConditions = ["order"];
        }

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($conditions)
            ->order($sortConditions);

        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $query->innerJoin("participant_topic", [
                "participant_topic.id = topic.id",
                "participant_topic.participant_id" => $authorisation->id
            ]);
        }

        return $query;
    }

    /**
     * Delete dependent data.
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["id"]);
        $query->andWhere(["topic_id" => $id]);

        $result = $query->execute()->fetchAll("assoc");
        if (is_array($result)) {
            $task = new TaskRepository($this->queryFactory);
            foreach ($result as $resultItem) {
                $taskId = $resultItem["id"];
                $task->deleteById($taskId);
            }
        }
    }

    /**
     * Export all topic data as spreadsheet
     * @param string $id ID of the topic to be exported
     * @param string $exportType Export output format
     * @return ExportData | null string converted export data
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     */
    public function export(string $id, string $exportType): ExportData | null
    {
        $path = "export";
        if (!is_dir($path)) {
            mkdir($path);
        }
        $path = $path . DIRECTORY_SEPARATOR . $id;
        if (!is_dir($path)) {
            mkdir($path);
        } else {
            $files = glob($path . DIRECTORY_SEPARATOR . "*", GLOB_MARK);
            foreach ($files as $file) {
                if (!is_dir($file)) {
                    unlink($file);
                }
            }
        }
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $this->fillSpreadsheet($spreadsheet, $id, $path);
        $spreadsheet->setActiveSheetIndex(0);

        $url = null;
        switch (strtolower($exportType)) {
            case ExportType::XLSX:
                $url = $path . DIRECTORY_SEPARATOR . "topic-export-$id.xlsx";
                $writer = new Xlsx($spreadsheet);
                $writer->save($url);
                break;
            case ExportType::XLS:
                $url = $path . DIRECTORY_SEPARATOR . "topic-export-$id.xls";
                $writer = new Xls($spreadsheet);
                $writer->save($url);
                break;
            case ExportType::ODS:
                $url = $path . DIRECTORY_SEPARATOR . "topic-export-$id.ods";
                $writer = new Ods($spreadsheet);
                $writer->save($url);
                break;
        }

        return new ExportData($url, $path);
    }

    /**
     * Fill spreadsheet with export data of all topics
     * @param Spreadsheet $spreadsheet Spreadsheet
     * @param string $id Id of the topic to be exported
     * @param string $path Saving path
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     */
    public function fillSpreadsheet(Spreadsheet $spreadsheet, string $id, string $path): void
    {
        //get task
        $query = $this->queryFactory->newSelect("task");
        $query->select(["*"])
            ->andWhere(["topic_id" => $id])
            ->order("order");
        $rows = $query->execute()->fetchAll("assoc");
        if (is_array($rows) and sizeof($rows) > 0) {
            foreach ($rows as $index => $taskItem) {
                $reader = new ArrayReader($taskItem);
                $detailId = $reader->findString("id");
                $name = $reader->findString("name");
                $taskType = $reader->findString("task_type");
                if ($name) {
                    $name = preg_replace('/[^a-zA-Z0-9]/', ' ', $name);
                }

                $detailRows = false;
                $exportColumns = [];

                $detailQuery = $this->queryFactory->newSelect("selection_view");
                $detailQuery
                    ->innerJoin("selection_view_idea", [
                        "selection_view_idea.parent_id = selection_view.id",
                        "selection_view_idea.type = selection_view.type"
                    ])
                    ->innerJoin("idea", "selection_view_idea.idea_id = idea.id")
                    ->andWhere(["selection_view.task_id" => $detailId]);

                if (strtolower($taskType) == TaskType::VOTING) {
                    $detailQuery->select([
                        "idea.id",
                        "idea.keywords",
                        "idea.description",
                        "idea.order",
                        "idea.parameter",
                        "idea.participant_id",
                        "idea.state",
                        "idea.task_id",
                        "idea.timestamp",
                        "idea.reference_id",
                        "vote_result.count_participant as count",
                        "vote_result.sum_rating as sum"
                    ])
                        ->innerJoin("vote_result", "vote_result.idea_id = idea.id")
                        ->order("selection_view_idea.order");
                    $detailRows = $detailQuery->execute()->fetchAll("assoc");
                    $exportColumns = ["keywords", "description", "count", "sum"];
                } elseif (strtolower($taskType) == TaskType::CATEGORISATION) {
                    $detailQuery->select([
                        "idea.id",
                        "idea.keywords",
                        "idea.description",
                        "idea.order",
                        "idea.parameter",
                        "idea.participant_id",
                        "idea.state",
                        "idea.task_id",
                        "idea.timestamp",
                        "idea.reference_id",
                        "category.keywords as category_keywords",
                        "category.description as category_description",
                        "category.id as category_id"
                    ])
                        ->join([
                            "category" => [
                                "table" => "idea",
                                "type" => "INNER",
                                "conditions" => [
                                    "selection_view_idea.parent_id = category.id",
                                    "selection_view_idea.type" => strtoupper(ViewType::HIERARCHY)
                                ]
                            ]
                        ])
                        ->order(["category.keywords", "selection_view_idea.order"]);
                    $detailRows = $detailQuery->execute()->fetchAll("assoc");
                    $exportColumns = [
                        "category_keywords",
                        "category_description",
                        "keywords",
                        "description"
                    ];
                } elseif (strtolower($taskType) == TaskType::BRAINSTORMING ||
                    strtolower($taskType) == TaskType::SELECTION
                ) {
                    $detailQuery->select([
                        "idea.id",
                        "idea.keywords",
                        "idea.description",
                        "idea.order",
                        "idea.parameter",
                        "idea.participant_id",
                        "idea.state",
                        "idea.task_id",
                        "idea.timestamp",
                        "idea.reference_id"
                    ])
                        ->order("selection_view_idea.order");
                    $detailRows = $detailQuery->execute()->fetchAll("assoc");
                    $exportColumns = ["keywords", "description"];
                } elseif (strtolower($taskType) == TaskType::INFORMATION) {
                    $moduleQuery = $this->queryFactory->newSelect("module")
                        ->select(["module.name"])
                        ->andWhere(["task_id" => $detailId, "module.name IN" => ["quiz", "survey", "talk"]]);
                    $isQuiz = $moduleQuery->execute()->rowCount() > 0;
                    if ($isQuiz) {
                        $detailQuery = $this->queryFactory->newSelect("question");
                        $detailQuery
                            ->leftJoin("choice_question", [
                                "choice_question.question_id = question.id"
                            ])
                            ->leftJoin("answer", [
                                "answer.question_id = question.id"
                            ])
                            ->leftJoin("choice_answer", [
                                "choice_answer.choice_id = choice_question.id",
                                "choice_answer.answer_id = answer.id"
                            ])
                            ->andWhere([
                                "question.task_id" => $detailId,
                                "(answer.id is null or choice_answer.choice_id is not null)"
                            ]);

                        $detailQuery->select([
                            "question.id",
                            "question.title as question_title",
                            "question.description as question_description",
                            "question.hint as question_hint",
                            "question.explanation as question_explanation",
                            "question.order as question_order",
                            "question.answer_type",
                            "question.has_correct_answer as is_quiz_question",
                            "question.correct_answer",
                            "question.dependence_question_id",
                            "question.dependence_answer",
                            "question.min_value",
                            "question.max_value",
                            "question.points",
                            "question.media_id",
                            "answer.id as answer_id",
                            "answer.title as answer_title",
                            "answer.media_id as answer_media_id",
                            "answer.is_correct",
                            "answer.order as answer_order",
                            "is_correct" => $detailQuery->func()->cast("
                                IF(
                                    IFNULL(
                                        answer.is_correct,
                                        IF(
                                            question.has_correct_answer = 1 AND
                                            choice_question.value = question.correct_answer,
                                            1,
                                            0
                                        )
                                    ) = 1,
                                    'true',
                                    'false'
                                )", "CHAR"),
                            "choice_question.participant_id",
                            "value" => $detailQuery->func()->cast("
                                IFNULL(
                                    answer.title,
                                    choice_question.value
                                )", "CHAR"),
                        ])
                            ->order([
                                "question.order",
                                "answer.order",
                                "choice_question.value",
                                "choice_question.participant_id"
                            ]);
                        $detailRows = $detailQuery->execute()->fetchAll("assoc");
                        $exportColumns = [
                            "question_title",
                            "question_description",
                            "question_hint",
                            "question_explanation",
                            "answer_type",
                            "answer_title",
                            "is_quiz_question",
                            "is_correct",
                            "correct_value",
                            "value",
                            "participant_id"
                        ];
                    } else {
                        $detailQuery->select([
                            "idea.id",
                            "idea.keywords",
                            "idea.description",
                            "idea.order",
                            "idea.parameter",
                            "idea.participant_id",
                            "idea.state",
                            "idea.task_id",
                            "idea.timestamp",
                            "idea.reference_id"
                        ])
                            ->order("selection_view_idea.order");
                        $detailRows = $detailQuery->execute()->fetchAll("assoc");
                        $exportColumns = ["keywords", "description"];
                    }
                }

                if (sizeof($exportColumns) > 0) {
                    $sheet = $spreadsheet->createSheet();
                    if ($name) {
                        $sheet->setTitle(mb_substr($name, 0, 31));
                    }

                    $alphas = range('A', 'Z');
                    foreach ($exportColumns as $columnIndex => $columnName) {
                        if ($columnName === "participant_id") {
                            $sheet->setCellValue("$alphas[$columnIndex]1", "participant");
                        } else {
                            $sheet->setCellValue("$alphas[$columnIndex]1", $columnName);
                        }
                        $styleArray = [
                            'font' => [
                                'bold' => true,
                            ],
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_LEFT,
                            ],
                            'borders' => [
                                'bottom' => [
                                    'borderStyle' => Border::BORDER_THIN,
                                ],
                            ],
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'color' => [
                                    'argb' => 'FFA0A0A0',
                                ],
                            ],
                        ];
                        $sheet->getStyle("$alphas[$columnIndex]1")->applyFromArray($styleArray);
                    }
                    $rowNumber = 1;
                    if (is_array($detailRows) and sizeof($detailRows) > 0) {
                        foreach ($detailRows as $detailIndex => $detailItem) {
                            $rowNumber = $detailIndex + 2;
                            $detailReader = new ArrayReader($detailItem);
                            foreach ($exportColumns as $columnIndex => $columnName) {
                                $columnLetter = $alphas[$columnIndex];
                                $detailValue = $detailReader->findString($columnName);
                                if ($columnName === "participant_id" and $detailValue) {
                                    $detailValue = hash('crc32', $detailValue);
                                }
                                $hasImage = false;
                                if (str_contains($columnName, "image") !== false) {
                                    $imageId = $detailReader->findString($columnName . "_id");
                                    // v2: images are stored in media (idea_media)
                                    $queryImage = $this->queryFactory->newSelect("media");
                                    $queryImage->select(["image" => "media.data"])
                                        ->innerJoin("idea_media", "idea_media.media_id = media.id")
                                        ->andWhere(["idea_media.idea_id" => $imageId])
                                        ->limit(1);
                                    $imageRows = $queryImage->execute()->fetchAll("assoc");
                                    if (is_array($imageRows) and sizeof($imageRows) > 0) {
                                        $imageReader = new ArrayReader($imageRows[0]);
                                        $detailValue = $imageReader->findString("image");
                                    }
                                    if ($detailValue) {
                                        $imageName = $detailReader->findString("category_id");
                                        if (!$imageName || $columnName == "image") {
                                            $imageName = $detailReader->findString("id");
                                        }
                                        $imageDescription = $detailReader->findString("keywords");
                                        $imagePath = $this->convertBase64ToImage(
                                            $detailValue,
                                            $path . DIRECTORY_SEPARATOR,
                                            $imageName
                                        );

                                        if ($imagePath != "") {
                                            $drawing = new Drawing();
                                            $drawing->setName($imageName);
                                            $drawing->setDescription($imageDescription);
                                            $drawing->setPath($imagePath);
                                            $drawing->setCoordinates("$columnLetter$rowNumber");
                                            $drawing->setWidth(200);
                                            $drawing->setWorksheet($sheet);
                                            $actualRowHeight = $sheet->getRowDimension($rowNumber)->getRowHeight("px");
                                            if ($actualRowHeight < $drawing->getHeight()) {
                                                $sheet->getRowDimension($rowNumber)
                                                    ->setRowHeight($drawing->getHeight(), "px");
                                            }
                                            $hasImage = true;
                                        }
                                    }
                                }

                                if (!$hasImage) {
                                    $sheet->setCellValue("$columnLetter$rowNumber", $detailValue);
                                    if (strpos($columnName, "link") !== false && $detailValue) {
                                        $sheet
                                            ->getCell("$columnLetter$rowNumber")
                                            ->getHyperlink()
                                            ->setUrl($detailValue);
                                    }
                                }
                            }
                        }
                    }

                    foreach ($exportColumns as $columnIndex => $columnName) {
                        $columnLetter = $alphas[$columnIndex];
                        if (strpos($columnName, "image") !== false) {
                            $sheet->getColumnDimension($columnLetter)->setWidth(200, "px");
                        } elseif (strpos($columnName, "description") !== false) {
                            $sheet->getColumnDimension($columnLetter)->setWidth(300, "px");
                            $sheet->getStyle($columnLetter."1:".$columnLetter.$rowNumber)
                                ->getAlignment()->setWrapText(true);
                            $sheet->setSelectedCell("A1");
                        } elseif (strpos($columnName, "link") !== false) {
                            $sheet->getColumnDimension($columnLetter)->setWidth(300, "px");
                            $sheet->getStyle($columnLetter."1:".$columnLetter.$rowNumber)
                                ->getAlignment()->setWrapText(true);
                            if ($rowNumber > 1) {
                                $sheet->getStyle($columnLetter."2:".$columnLetter.$rowNumber)
                                    ->getFont()->getColor()->setARGB("FF0000FF");
                            }
                            $sheet->setSelectedCell("A1");
                        } else {
                            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
                        }
                    }
                }
            }
        }
    }

    /**
     * Check if there is something to export
     * @param string $id Id of the topic to be exported
     * @return bool If true, export is valid
     */
    public function hasExportData(string $id): bool
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["*"])
            ->andWhere(["topic_id" => $id]);
        return $query->execute()->count() > 0;
    }

    /**
     * convert base64 string to image
     * @param string $base64Code Base64 coded image
     * @param string $path Saving path
     * @param string|null $imageName Image title without extension
     * @return string Result path
     */
    private function convertBase64ToImage(string $base64Code, string $path, string $imageName = null): string
    {
        if (!empty($base64Code) && !empty($path)) {
            // split the string to get extension and remove not required part
            // $stringPieces[0] = to get image extension
            // $stringPieces[1] = actual string to convert into image
            $stringPieces = explode(";base64,", $base64Code);

            /*@ Get type of image ex. png, jpg, etc. */
            // $imageType[1] will return type
            $imageTypePieces = explode("image/", $stringPieces[0]);

            if (sizeof($imageTypePieces) < 2) {
                return "";
            }

            $imageType = $imageTypePieces[1];

            /*@ Create full path with image name and extension */
            $storeAt = $path.md5(uniqid()).'.'.$imageType;

            /*@ If image name available then use that  */
            if (!empty($imageName)) {
                $storeAt = $path . $imageName . '.' . $imageType;
            }

            $decodedString = base64_decode($stringPieces[1]);
            file_put_contents($storeAt, $decodedString);

            return $storeAt;
        }
        return "";
    }

    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "session_id" => $data->sessionId ?? null,
            "title" => $data->title ?? null,
            "description" => $data->description ?? null,
            "order" => $data->order ?? null,
            "is_active" => isset($data->isActive) ? $this->convertBoolToTinyInt((bool)$data->isActive) : null,
        ];
    }

    /**
     * Clone entity row.
     * @param string $oldId Old table primary key
     * @param string | null $newParentId New parent key value to be inserted
     * @param bool $cloneDependencies If false, ignore cloneDependencies function
     * @param string | null $batchId The batch id the clone belongs to
     * @return string | null The new created entity id
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null
    ): ?string {
        $newId = $this->queryFactory->newClone(
            $this->getEntityName(),
            ["id" => $oldId],
            $this->cloneColumns(),
            $this->parentIdName,
            $newParentId
        );
        $cleanup = !$batchId;

        if (!$newParentId) {
            $selectParentId = $this->queryFactory->newQuery()->from($this->getEntityName())
                ->select([$this->parentIdName])
                ->where(["id" => $oldId]);

            $select = $this->queryFactory->newQuery()->from($this->getEntityName())
                ->select(["(count(*) - 1) as count"])
                ->where([$this->parentIdName => $selectParentId]);

            $this->queryFactory->newUpdate(
                $this->getEntityName(),
                ["order" => $select, "timestamp" => date('Y-m-d H:i:s')]
            )
                ->andWhere(["id" => $newId])
                ->execute();
        }

        if ($newId) {
            $batchId = uuid_create();
            $this->queryFactory->newInsert(
                'clone_helper',
                [
                    'batch_id' => $batchId,
                    'target_id' => $newId,
                    'source_id' => $oldId,
                    'table_name' => $this->getEntityName()
                ]
            )->execute();

            if ($cloneDependencies) {
                $this->cloneDependencies($oldId, $newId, $batchId);
            }
        }
        if ($cleanup) {
            $this->cleanupCloneHelper($batchId);
        }
        return $newId;
    }

    /**
     * Include dependent data.
     * @param string $oldId Old table primary key
     * @param string $newId Old table primary key
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId): void
    {
        $taskRepository = new TaskRepository($this->queryFactory);
        $taskRepository->setAuthorisation($this->getAuthorisation());

        $tasks = array_column(
            $this->queryFactory->newSelect("task")
                ->select([
                    "id"
                ])
                ->andWhere([
                    "topic_id" => $oldId,
                ])
                ->execute()
                ->fetchAll("assoc"),
            "id"
        );
        $taskMappingList = [];
        foreach ($tasks as $oldTaskId) {
            $newTaskId = $taskRepository->clone($oldTaskId, $newId, true, $batchId);
            array_push($taskMappingList, $newTaskId);
        }

        // Correct all parameters of tasks
        foreach ($taskMappingList as $key) {
            $taskRepository->correctParameter($key, $batchId);
        }
    }

    /**
     * List of columns to be cloned
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "title",
            "description",
            "order",
            "is_active",
        ];
    }
}
