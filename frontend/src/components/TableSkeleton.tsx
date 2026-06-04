interface TableSkeletonProps {
  columns: number;
  rows?: number;
}

export default function TableSkeleton({ columns, rows = 5 }: TableSkeletonProps) {
  return (
    <div className="card table-wrap">
      <table>
        <thead>
          <tr>
            {Array.from({ length: columns }).map((_, index) => (
              <th key={index}>
                <div
                  className="skel skel-h"
                  style={{ width: `${60 + index * 10}px` }}
                />
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {Array.from({ length: rows }).map((_, rowIdx) => (
            <tr key={rowIdx}>
              {Array.from({ length: columns }).map((_, colIdx) => (
                <td key={colIdx}>
                  <div
                    className="skel skel-h"
                    style={{ width: `${50 + ((rowIdx + colIdx) % 4) * 20}px` }}
                  />
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      <style>{`
        .skel {
            border-radius: 4px;
            background: linear-gradient(
              90deg,
              #e2e8f0 25%,
              #f1f5f9 50%,
              #e2e8f0 75%
            );
            background-size: 200% 100%;
            animation: shimmer 1.4s infinite;
          }
          .skel-h { height: 14px; }
          @keyframes shimmer {
            from { background-position: 200% 0; }
            to { background-position: -200% 0; }
          }
        `}</style>
    </div>
  );
}
