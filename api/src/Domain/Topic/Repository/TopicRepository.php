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
use Cake\Database\Query\SelectQuery;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository.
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
     *
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationRole(
        ?string $id,
        ?string $detailEntity = null,
        bool $checkReadRole = false,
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
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result query.
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        if (count($sortConditions) == 0) {
            $sortConditions = ["order"];
        }

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $query->innerJoin("participant_topic", [
                "participant_topic.id = topic.id",
                "participant_topic.participant_id" => $authorisation->id,
            ]);
        }

        return $query;
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["id"]);
        $query->andWhere(["topic_id" => $id]);

        $result = $query->execute()->fetchAll("assoc");
        $task = new TaskRepository($this->queryFactory);
        foreach ($result as $resultItem) {
            $taskId = $resultItem["id"];
            $task->deleteById($taskId);
        }
    }

    /**
     * Export all topic data as spreadsheet.
     *
     * @param string $id ID of the topic to be exported
     * @param string $exportType Export output format
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     * @return ExportData|null string converted export data
     */
    public function export(string $id, string $exportType): ?ExportData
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
     * Fill spreadsheet with export data of all topics.
     *
     * @param Spreadsheet $spreadsheet Spreadsheet
     * @param string $id Id of the topic to be exported
     * @param string $path Saving path
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     */
    public function fillSpreadsheet(Spreadsheet $spreadsheet, string $id, string $path): void
    {
        // get task
        $query = $this->queryFactory->newSelect("task");
        $query->select(["*"])
            ->andWhere(["topic_id" => $id])
            ->orderBy("order");
        $rows = $query->execute()->fetchAll("assoc");
        foreach ($rows as $taskItem) {
            $reader = new ArrayReader($taskItem);
            $detailId = (string)$reader->findString("id");
            $name = $reader->findString("name");
            $taskType = strtolower((string)$reader->findString("task_type"));
            if ($name) {
                $name = preg_replace('/[^a-zA-Z0-9]/', ' ', $name);
            }

            [$detailRows, $exportColumns] = $this->getExportDetails($detailId, $taskType);
            if (sizeof($exportColumns) > 0) {
                $this->addExportSheet($spreadsheet, $name, $detailRows, $exportColumns, $path);
            }
        }
    }

    /**
     * Get the export rows and columns of a task.
     *
     * @param string $taskId Id of the task to be exported
     * @param string $taskType Type of the task (lower case)
     * @return array{0: array, 1: array<int, string>} The detail rows and the export columns
     */
    private function getExportDetails(string $taskId, string $taskType): array
    {
        $ideaColumns = [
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
        ];
        $detailQuery = $this->queryFactory->newSelect("selection_view");
        $detailQuery
            ->innerJoin("selection_view_idea", [
                "selection_view_idea.parent_id = selection_view.id",
                "selection_view_idea.type = selection_view.type",
            ])
            ->innerJoin("idea", "selection_view_idea.idea_id = idea.id")
            ->andWhere(["selection_view.task_id" => $taskId]);

        if ($taskType == TaskType::VOTING) {
            $detailQuery->select(array_merge($ideaColumns, [
                "vote_result.count_participant as count",
                "vote_result.sum_rating as sum",
            ]))
                ->innerJoin("vote_result", "vote_result.idea_id = idea.id")
                ->orderBy("selection_view_idea.order");

            return [$detailQuery->execute()->fetchAll("assoc"), ["keywords", "description", "count", "sum"]];
        }
        if ($taskType == TaskType::CATEGORISATION) {
            $detailQuery->select(array_merge($ideaColumns, [
                "category.keywords as category_keywords",
                "category.description as category_description",
                "category.id as category_id",
            ]))
                ->join([
                    "category" => [
                        "table" => "idea",
                        "type" => "INNER",
                        "conditions" => [
                            "selection_view_idea.parent_id = category.id",
                            "selection_view_idea.type" => strtoupper(ViewType::HIERARCHY),
                        ],
                    ],
                ])
                ->orderBy(["category.keywords", "selection_view_idea.order"]);

            return [
                $detailQuery->execute()->fetchAll("assoc"),
                ["category_keywords", "category_description", "keywords", "description"],
            ];
        }
        $isInformation = $taskType == TaskType::INFORMATION;
        if ($isInformation && $this->isQuizTask($taskId)) {
            return [
                $this->getQuizExportQuery($taskId)->execute()->fetchAll("assoc"),
                [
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
                    "participant_id",
                ],
            ];
        }
        if ($isInformation || $taskType == TaskType::BRAINSTORMING || $taskType == TaskType::SELECTION) {
            $detailQuery->select($ideaColumns)
                ->orderBy("selection_view_idea.order");

            return [$detailQuery->execute()->fetchAll("assoc"), ["keywords", "description"]];
        }

        return [[], []];
    }

    /**
     * Check if the information task is a quiz, survey or talk.
     *
     * @param string $taskId Id of the task
     * @return bool True if the task contains questions
     */
    private function isQuizTask(string $taskId): bool
    {
        $moduleQuery = $this->queryFactory->newSelect("module")
            ->select(["module.name"])
            ->andWhere(["task_id" => $taskId, "module.name IN" => ["quiz", "survey", "talk"]]);

        return $moduleQuery->execute()->rowCount() > 0;
    }

    /**
     * Get the export query for the questions and answers of a quiz task.
     *
     * @param string $taskId Id of the task
     * @return SelectQuery<mixed> The query
     */
    private function getQuizExportQuery(string $taskId): SelectQuery
    {
        $detailQuery = $this->queryFactory->newSelect("question");
        $detailQuery
            ->leftJoin("choice_question", [
                "choice_question.question_id = question.id",
            ])
            ->leftJoin("answer", [
                "answer.question_id = question.id",
            ])
            ->leftJoin("choice_answer", [
                "choice_answer.choice_id = choice_question.id",
                "choice_answer.answer_id = answer.id",
            ])
            ->andWhere([
                "question.task_id" => $taskId,
                "(answer.id is null or choice_answer.choice_id is not null)",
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
            ->orderBy([
                "question.order",
                "answer.order",
                "choice_question.value",
                "choice_question.participant_id",
            ]);

        return $detailQuery;
    }

    /**
     * Add a worksheet with the export data of a task.
     *
     * @param Spreadsheet $spreadsheet Spreadsheet
     * @param string|null $name Name of the task (sheet title)
     * @param array $detailRows The export rows
     * @param array<int, string> $exportColumns The export columns
     * @param string $path Saving path for images
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     * @return void
     */
    private function addExportSheet(
        Spreadsheet $spreadsheet,
        ?string $name,
        array $detailRows,
        array $exportColumns,
        string $path,
    ): void {
        $sheet = $spreadsheet->createSheet();
        if ($name) {
            $sheet->setTitle(mb_substr($name, 0, 31));
        }

        $alphas = range('A', 'Z');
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
        foreach ($exportColumns as $columnIndex => $columnName) {
            $sheet->setCellValue(
                "$alphas[$columnIndex]1",
                $columnName === "participant_id" ? "participant" : $columnName
            );
            $sheet->getStyle("$alphas[$columnIndex]1")->applyFromArray($styleArray);
        }
        $rowNumber = 1;
        foreach ($detailRows as $detailIndex => $detailItem) {
            $rowNumber = $detailIndex + 2;
            $detailReader = new ArrayReader($detailItem);
            foreach ($exportColumns as $columnIndex => $columnName) {
                $this->writeExportCell($sheet, $detailReader, $columnName, $alphas[$columnIndex], $rowNumber, $path);
            }
        }

        foreach ($exportColumns as $columnIndex => $columnName) {
            $this->formatExportColumn($sheet, $columnName, $alphas[$columnIndex], $rowNumber);
        }
    }

    /**
     * Write a value of the export data into the worksheet.
     *
     * @param Worksheet $sheet The worksheet
     * @param ArrayReader $detailReader The export row
     * @param string $columnName The export column
     * @param string $columnLetter The column letter in the worksheet
     * @param int $rowNumber The row number in the worksheet
     * @param string $path Saving path for images
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @return void
     */
    private function writeExportCell(
        Worksheet $sheet,
        ArrayReader $detailReader,
        string $columnName,
        string $columnLetter,
        int $rowNumber,
        string $path,
    ): void {
        $detailValue = $detailReader->findString($columnName);
        if ($columnName === "participant_id" and $detailValue) {
            $detailValue = hash('crc32', $detailValue);
        }
        $hasImage = false;
        if (str_contains($columnName, "image")) {
            $hasImage = $this->addExportImage(
                $sheet,
                $detailReader,
                $columnName,
                $columnLetter,
                $rowNumber,
                $path,
                $detailValue
            );
        }

        if (!$hasImage) {
            $sheet->setCellValue("$columnLetter$rowNumber", $detailValue);
            if (str_contains($columnName, "link") && $detailValue) {
                $sheet
                    ->getCell("$columnLetter$rowNumber")
                    ->getHyperlink()
                    ->setUrl($detailValue);
            }
        }
    }

    /**
     * Add the image of an image column to the worksheet.
     *
     * @param Worksheet $sheet The worksheet
     * @param ArrayReader $detailReader The export row
     * @param string $columnName The export column
     * @param string $columnLetter The column letter in the worksheet
     * @param int $rowNumber The row number in the worksheet
     * @param string $path Saving path for images
     * @param string|null $detailValue The cell value, replaced by the image data if an image exists
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @return bool True if the image was added
     */
    private function addExportImage(
        Worksheet $sheet,
        ArrayReader $detailReader,
        string $columnName,
        string $columnLetter,
        int $rowNumber,
        string $path,
        ?string &$detailValue,
    ): bool {
        $imageId = $detailReader->findString($columnName . "_id");
        // v2: images are stored in media (idea_media)
        $queryImage = $this->queryFactory->newSelect("media");
        $queryImage->select(["image" => "media.data"])
            ->innerJoin("idea_media", "idea_media.media_id = media.id")
            ->andWhere(["idea_media.idea_id" => $imageId])
            ->limit(1);
        $imageRows = $queryImage->execute()->fetchAll("assoc");
        if (sizeof($imageRows) > 0) {
            $imageReader = new ArrayReader($imageRows[0]);
            $detailValue = $imageReader->findString("image");
        }
        if (!$detailValue) {
            return false;
        }

        $imageName = $detailReader->findString("category_id");
        if (!$imageName) {
            $imageName = $detailReader->findString("id");
        }
        $imageDescription = $detailReader->findString("keywords");
        $imagePath = $this->convertBase64ToImage(
            $detailValue,
            $path . DIRECTORY_SEPARATOR,
            $imageName
        );
        if ($imagePath == "") {
            return false;
        }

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

        return true;
    }

    /**
     * Format a column of the export worksheet.
     *
     * @param Worksheet $sheet The worksheet
     * @param string $columnName The export column
     * @param string $columnLetter The column letter in the worksheet
     * @param int $rowNumber The last row number in the worksheet
     * @return void
     */
    private function formatExportColumn(
        Worksheet $sheet,
        string $columnName,
        string $columnLetter,
        int $rowNumber,
    ): void {
        if (str_contains($columnName, "image")) {
            $sheet->getColumnDimension($columnLetter)->setWidth(200, "px");
        } elseif (str_contains($columnName, "description")) {
            $sheet->getColumnDimension($columnLetter)->setWidth(300, "px");
            $sheet->getStyle($columnLetter . "1:" . $columnLetter . $rowNumber)
                ->getAlignment()->setWrapText(true);
            $sheet->setSelectedCell("A1");
        } elseif (str_contains($columnName, "link")) {
            $sheet->getColumnDimension($columnLetter)->setWidth(300, "px");
            $sheet->getStyle($columnLetter . "1:" . $columnLetter . $rowNumber)
                ->getAlignment()->setWrapText(true);
            if ($rowNumber > 1) {
                $sheet->getStyle($columnLetter . "2:" . $columnLetter . $rowNumber)
                    ->getFont()->getColor()->setARGB("FF0000FF");
            }
            $sheet->setSelectedCell("A1");
        } else {
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }
    }

    /**
     * Check if there is something to export.
     *
     * @param string $id Id of the topic to be exported
     * @return bool If true, export is valid
     */
    public function hasExportData(string $id): bool
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["*"])
            ->andWhere(["topic_id" => $id]);

        return $query->execute()->rowCount() > 0;
    }

    /**
     * convert base64 string to image.
     *
     * @param string $base64Code Base64 coded image
     * @param string $path Saving path
     * @param string|null $imageName Image title without extension
     * @return string Result path
     */
    private function convertBase64ToImage(string $base64Code, string $path, ?string $imageName = null): string
    {
        if (!empty($base64Code) && !empty($path)) {
            // split the string to get extension and remove not required part
            // $stringPieces[0] = to get image extension
            // $stringPieces[1] = actual string to convert into image
            $stringPieces = explode(";base64,", $base64Code);

            /* @ Get type of image ex. png, jpg, etc. */
            // $imageType[1] will return type
            $imageTypePieces = explode("image/", $stringPieces[0]);

            if (sizeof($imageTypePieces) < 2) {
                return "";
            }

            $imageType = $imageTypePieces[1];

            /* @ Create full path with image name and extension */
            $storeAt = $path . md5(uniqid()) . '.' . $imageType;

            /* @ If image name available then use that */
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
     *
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
     *
     * @param string $oldId Old table primary key
     * @param string|null $newParentId New parent key value to be inserted
     * @param bool $cloneDependencies If false, ignore cloneDependencies function
     * @param string|null $batchId The batch id the clone belongs to
     * @return string|null The new created entity id
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null,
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
            $selectParentId = $this->queryFactory->newSelect($this->getEntityName())
                ->select([$this->parentIdName])
                ->where(["id" => $oldId]);

            $select = $this->queryFactory->newSelect($this->getEntityName())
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
                    'table_name' => $this->getEntityName(),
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
     *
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
                    "id",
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
     * List of columns to be cloned.
     *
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
