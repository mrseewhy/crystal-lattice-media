import type { RouteObject } from "react-router";
import PublicContentPage from "../pages/site/PublicContentPage";
export const publicRoutes: RouteObject[] = [
  {
    index: true,
    element: <PublicContentPage />,
    handle: {
      seo: {
        label: "Home",
        title: "Crystal Lattice Media",
        description:
          "Communication training, media services and independent reporting.",
      },
    },
  },
  { path: "*", element: <PublicContentPage /> },
];
