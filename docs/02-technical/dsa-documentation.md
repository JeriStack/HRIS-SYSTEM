# NEXORA HR — Data Structures & Algorithms (DSA) Reference, Complexity & Flowcharts

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.  
**Module:** Custom Data Structures & Algorithms Library & Academic Workbench  
**Implementation Status:** Implemented and Verified (`app/dsa/`, `app/controllers/DsaController.php`, `tests/Unit/DSA/`, `tests/Integration/DSA/`, `benchmarks/`)

> For developer setup and PHP usage snippets, see the code-adjacent [app/dsa/README.md](../../app/dsa/README.md). For full empirical scaling tables ($N = 10 \dots 10{,}000$), see [benchmarks/README.md](../../benchmarks/README.md) and [benchmark_tables.md](../../benchmarks/results/tables/benchmark_tables.md).

---

## 1. Architectural Role & Academic Boundaries

In **NEXORA HR**, the `app/dsa/` subsystem serves two complementary roles:
1. **Practical In-Memory HRIS Processing (`app/services/`):** Bounded, role-authorized working sets retrieved from MySQL (pending leave FIFO approval queue, employee directory sorting/search, recent activity LIFO stack, $O(1)$ employee lookup) are processed with custom structures and algorithms.
2. **Interactive DSA Laboratory (`/dsa` via `DsaController`):** An interactive workbench accessible to authorized HR and Admin users with step-by-step execution telemetry (`App\Services\DsaTraceService`).

### Custom Implementations vs. PHP Built-Ins Avoided

| Component | Custom Implementation (`app/dsa/`) | PHP Built-In Equivalent Avoided |
| :--- | :--- | :--- |
| **Array (`ArrayStructure` / `ArrayWrapper`)** | Contiguous `0..n-1` index management with manual `for`-loop shifting on `insert()` and `delete()` | `array_splice()` |
| **Linked List (`Node` & `LinkedList`)** | Dynamic `Node` objects with `$next` references, `$head` and `$tail` pointers | Indexed PHP `array` |
| **Stack (`Stack`)** | Explicit `$top` integer pointer (`-1` when empty) with manual push/pop arithmetic | `array_push()`, `array_pop()`, `end()` |
| **Queue (`Queue`)** | Linked `QueueNode` pointers (`$head`, `$tail`) achieving true $O(1)$ `enqueue()` and `dequeue()` | `array_shift()` ($O(n)$ re-index) |
| **Binary Search Tree (`BinarySearchTree`)** | Recursive/iterative `BSTNode` (`$key`, `$value`, `$left`, `$right`) with 3-case deletion | `ksort()` / associative array |
| **Hash Table (`HashTable`)** | Base-31 polynomial rolling `hash()`, bucket array, separate chaining (`HashNode`), dynamic resizing at $\alpha \ge 0.75$ | Native PHP associative `array` |
| **Searching (`LinearSearch`, `BinarySearch`)** | Explicit sequential scan and $O(\log n)$ midpoint halving (`$low`, `$high`, `$mid`) | `in_array()`, `array_search()` |
| **Sorting (`BubbleSort`, `SelectionSort`, `InsertionSort`, `MergeSort`, `QuickSort`)** | Hand-written swap, shift, stable merge, and median-of-three Lomuto partition | `sort()`, `usort()`, `array_multisort()` |

---

## 2. Implemented Inventory

| Category | Component Class | File Path | Primary HRIS Application |
| :--- | :--- | :--- | :--- |
| **Custom Array** | `App\Dsa\Structures\ArrayStructure` & `ArrayUtils` | `app/dsa/structures/ArrayStructure.php`, `app/dsa/arrays/ArrayUtils.php` | Indexed workforce buffer & multi-field record projection |
| **Linked List** | `App\Dsa\Structures\LinkedList` (`Node`) | `app/dsa/structures/LinkedList.php` | Sequential leave history chain & traversal demos |
| **Stack (LIFO)** | `App\Dsa\Structures\Stack` | `app/dsa/structures/Stack.php` | Recent activity log reversal (`RecentActivityStackService`) & undo trace |
| **Queue (FIFO)** | `App\Dsa\Structures\Queue` | `app/dsa/structures/Queue.php` | Fair FIFO pending leave approval queue (`LeaveApprovalQueueService`) |
| **Hash Table** | `App\Dsa\Structures\HashTable` | `app/dsa/structures/HashTable.php` | $O(1)$ average employee lookup by `employee_no` or `email` |
| **Binary Search Tree** | `App\Dsa\Structures\BinarySearchTree` | `app/dsa/structures/BinarySearchTree.php` | Ordered employee directory index & in/pre/post-order traversals |
| **Linear Search** | `App\Dsa\Algorithms\LinearSearch` | `app/dsa/algorithms/LinearSearch.php` | Unsorted multi-field substring filtering |
| **Binary Search** | `App\Dsa\Algorithms\BinarySearch` | `app/dsa/algorithms/BinarySearch.php` | $O(\log n)$ exact/first-match employee lookup on sorted keys |
| **Bubble Sort** | `App\Dsa\Algorithms\BubbleSort` | `app/dsa/algorithms/BubbleSort.php` | Early-exit adjacent-swap educational & small-set sorting |
| **Selection Sort** | `App\Dsa\Algorithms\SelectionSort` | `app/dsa/algorithms/SelectionSort.php` | Minimum-selection educational & benchmark baseline sorting |
| **Insertion Sort** | `App\Dsa\Algorithms\InsertionSort` | `app/dsa/algorithms/InsertionSort.php` | Low-overhead sorting for small / nearly-sorted department lists |
| **Merge Sort** | `App\Dsa\Algorithms\MergeSort` | `app/dsa/algorithms/MergeSort.php` | Guaranteed $O(n \log n)$ stable sorting of employee and leave tables |
| **Quick Sort** | `App\Dsa\Algorithms\QuickSort` | `app/dsa/algorithms/QuickSort.php` | High-speed median-of-three partitioning sort for large datasets |
| **Recursion** | `App\Dsa\Algorithms\RecursionHelper` | `app/dsa/algorithms/RecursionHelper.php` | Hierarchical tree traversal & recursive leave day aggregation |

---

## 3. Formal Time & Space Complexity Matrices

### 3.1 Six Core Data Structures

| Data Structure | Class | Operation | Best Time | Average Time | Worst Time | Auxiliary Space | Notes |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| **Array** | `ArrayStructure` / `ArrayWrapper` | `get($i)` / `update($i, $v)` | $O(1)$ | $O(1)$ | $O(1)$ | $O(1)$ | Direct zero-based index lookup |
| | | `add($v)` / `append($v)` | $O(1)$ | $O(1)$ | $O(1)$ | $O(1)$ | Appends at `$this->length` |
| | | `insert($i, $v)` / `delete($i)` | $O(1)$ (tail) | $O(n)$ | $O(n)$ | $O(1)$ | Manual element shifting |
| | | `search($v)` / `filter($fn)` | $O(1)$ | $O(n)$ | $O(n)$ | $O(1)$ / $O(k)$ | Sequential scan |
| **Linked List** | `LinkedList` & `Node` | `prepend($v)` / `append($v)` | $O(1)$ | $O(1)$ | $O(1)$ | $O(1)$ | Direct `$head` / `$tail` pointer update |
| | | `insertAt($pos, $v)` / `remove($v)` | $O(1)$ (ends) | $O(n)$ | $O(n)$ | $O(1)$ | Pointer relinking |
| | | `find($v)` / `traverse()` | $O(1)$ | $O(n)$ | $O(n)$ | $O(1)$ | Pointer traversal from `$head` |
| **Stack (LIFO)** | `Stack` | `push($v)` / `pop()` / `peek()` | $O(1)$ | $O(1)$ | $O(1)$ | $O(1)$ | Explicit `$top` pointer; safe `null` underflow |
| **Queue (FIFO)** | `Queue` | `enqueue($v)` / `dequeue()` / `peek()` | $O(1)$ | $O(1)$ | $O(1)$ | $O(1)$ | Linked `QueueNode` head/tail pointers |
| **Binary Search Tree** | `BinarySearchTree` | `insert($k, $v)` / `delete($k)` | $O(1)$ | $O(\log n)$ | $O(n)$ | $O(h)$ | Worst-case $O(n)$ on skewed/sorted input |
| | | `search($k)` / `contains($k)` | $O(1)$ | $O(\log n)$ | $O(n)$ | $O(1)$ | Iterative descent |
| | | `inOrder()` / `preOrder()` / `postOrder()` | $O(n)$ | $O(n)$ | $O(n)$ | $O(n)$ | Visits all $n$ nodes |
| **Hash Table** | `HashTable` | `set($k, $v)` / `get($k)` / `remove($k)` | $O(1)$ | $O(1)$ | $O(n)$ | $O(1)$ | Separate chaining; resizes at $\alpha \ge 0.75$ |

### 3.2 Seven Searching & Sorting Algorithms

| Algorithm | Class | Best Time | Average Time | Worst Time | Auxiliary Space | Stable? | Mutates Input? |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Linear Search** | `LinearSearch` | $O(1)$ | $O(n)$ | $O(n)$ | $O(1)$ | N/A | No |
| **Binary Search** | `BinarySearch` | $O(1)$ | $O(\log n)$ | $O(\log n)$ | $O(1)$ | N/A (requires sorted input) | No |
| **Bubble Sort** | `BubbleSort` | $O(n)$ (early-exit) | $O(n^2)$ | $O(n^2)$ | $O(1)$ | Yes | No |
| **Selection Sort** | `SelectionSort` | $O(n^2)$ | $O(n^2)$ | $O(n^2)$ | $O(1)$ | No | No |
| **Insertion Sort** | `InsertionSort` | $O(n)$ | $O(n^2)$ | $O(n^2)$ | $O(1)$ | Yes | No |
| **Merge Sort** | `MergeSort` | $O(n \log n)$ | $O(n \log n)$ | $O(n \log n)$ | $O(n)$ | Yes | No |
| **Quick Sort** | `QuickSort` | $O(n \log n)$ | $O(n \log n)$ | $O(n^2)$ | $O(\log n)$ | No (median-of-3) | No |

---

## 4. Balancing, Duplicate Policies & Architectural Safeguards

1. **BST Balancing Limitation:** `BinarySearchTree` is an unbalanced academic BST. Random insertion yields expected height $O(\log n)$, whereas strictly ascending/descending keys (e.g. `EMP-001`, `EMP-002`, `EMP-003`) degenerate the tree to height $n$ ($O(n)$ operations). Self-balancing trees (AVL / Red-Black) guarantee $O(\log n)$ worst-case height via rotations.
2. **Duplicate Key Policies:**
   - `BinarySearchTree::insert($key, $value)` updates the existing node's value in place without creating duplicate nodes.
   - `HashTable::set($key, $value)` updates the existing `HashNode` in the bucket chain without incrementing `size()`.
   - `BinarySearch::searchFirst()` locates the lowest-index match when duplicate sort keys occur.
3. **Database Authority & Bounded Memory (`MAX_DSA_DATASET = 2000`):** MySQL 8.0 InnoDB remains the authoritative source of truth for persistence, uniqueness, foreign keys, and ACID transactions. In-memory DSA structures operate strictly on bounded, role-authorized working sets.

---

## 5. Algorithmic Flowcharts & Pseudocode

### 5.1 Binary Search (`App\Dsa\Algorithms\BinarySearch`)

```mermaid
flowchart TD
    Start(["Start BinarySearch(sortedItems, target)"]) --> Init["low = 0, high = n - 1"]
    Init --> Cond{"low <= high?"}
    Cond -- "No" --> NotFound(["Return NULL (Not Found)"])
    Cond -- "Yes" --> Mid["mid = floor((low + high) / 2)\nvalue = sortedItems[mid][key]"]
    Mid --> Eq{"value == target?"}
    Eq -- "Yes" --> Found(["Return sortedItems[mid]"])
    Eq -- "No" --> Less{"value < target?"}
    Less -- "Yes" --> MoveRight["low = mid + 1"] --> Cond
    Less -- "No" --> MoveLeft["high = mid - 1"] --> Cond
```

### 5.2 Merge Sort (`App\Dsa\Algorithms\MergeSort`)

```mermaid
flowchart TD
    Start(["MergeSort(items)"]) --> Base{"length(items) <= 1?"}
    Base -- "Yes" --> RetBase(["Return items"])
    Base -- "No" --> Split["mid = floor(n / 2)\nleft = MergeSort(items[0..mid-1])\nright = MergeSort(items[mid..n-1])"]
    Split --> Merge["Merge(left, right):\nCompare head of left & right,\nappend smaller element preserving stability"]
    Merge --> RetSorted(["Return Merged Sorted Array"])
```

### 5.3 FIFO Leave Approval Queue & Hash Table Lookup

```mermaid
flowchart LR
    subgraph Queue["FIFO Queue (Pointer-Linked Nodes)"]
        Head["head pointer"] --> N1["Node 1\nOldest Pending"]
        N1 --> N2["Node 2"]
        N2 --> N3["Node 3\nNewest Pending"]
        Tail["tail pointer"] --> N3
    end
    Deq(["dequeue() -> O(1)"]) -.-> N1
    Enq(["enqueue(item) -> O(1)"]) -.-> N3
```

```mermaid
flowchart TD
    Start(["HashTable::get(key)"]) --> Hash["Compute Base-31 Polynomial Hash:\nindex = hash(key) mod capacity"]
    Hash --> Bucket["Access buckets[index] Chain"]
    Bucket --> Loop{"Traverse Bucket Entries"}
    Loop -- "entry.key === key" --> Hit(["Return entry.value (O(1) avg)"])
    Loop -- "End of Chain" --> Miss(["Return default / NULL"])
```

---

## 6. Empirical Performance Summary

Empirical benchmarks executed via `php benchmarks/run.php` and `tests/Unit/DSA/Benchmarks/` confirm the theoretical curves:

| Operation / Benchmark | Dataset Size ($N$) | Measured Execution Time | Verified Complexity | Visual Artifact |
| :--- | :---: | :---: | :---: | :--- |
| **Binary Search vs. Linear Search** | $N = 1{,}000$ | Binary: $< 0.01\text{ ms}$ vs. Linear: $\sim 0.18\text{ ms}$ | $O(\log n)$ vs. $O(n)$ | [`chart_search_execution_time.svg`](../../benchmarks/results/graphs/chart_search_execution_time.svg) |
| **Merge vs. Quick vs. Insertion Sort** | $N = 1{,}000$ (Random) | Merge: $\sim 1.8\text{ ms}$, Quick: $\sim 1.2\text{ ms}$, Insertion: $\sim 18.5\text{ ms}$ | $O(n \log n)$ vs. $O(n^2)$ | [`chart_sorting_execution_time.svg`](../../benchmarks/results/graphs/chart_sorting_execution_time.svg) |
| **Arrangement Sensitivity** | $N = 1{,}000$ (Sorted/Rev) | Insertion $O(n)$ on sorted; Merge stable $O(n \log n)$ across all | Arrangement-verified | [`chart_sorting_arrangements.svg`](../../benchmarks/results/graphs/chart_sorting_arrangements.svg) |
| **Hash Table Lookup (`employee_no`)** | $N = 1{,}000$ | $< 0.005\text{ ms}$ per lookup | $O(1)$ average | `tests/Integration/DSA/EmployeeLookupHashTableTest.php` |
| **FIFO Queue Enqueue + Dequeue** | $N = 500$ | $< 0.25\text{ ms}$ total | $O(1)$ per op | `tests/Integration/DSA/LeaveApprovalQueueTest.php` |
